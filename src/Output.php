<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Output;

use JDZ\Output\Verbosity;

class Output
{
  private string $mode;
  private Verbosity $verbosity = Verbosity::ALL;
  private array $output = []; // output messages based on verbosity
  private array $dump = [];   // all messages regardless of verbosity

  public function __construct(?string $mode = null)
  {
    if (null === $mode) {
      $mode = 'cli' === \PHP_SAPI ? 'cli' : '';
    }
    $this->mode = $mode;
  }

  public function __toString(): string
  {
    return $this->toString();
  }

  public function setVerbosity(Verbosity|int $verbosity): self
  {
    $this->verbosity = $verbosity instanceof Verbosity
      ? $verbosity
      : Verbosity::from($verbosity);

    return $this;
  }

  public function getVerbosity(): Verbosity
  {
    return $this->verbosity;
  }

  public function toString(bool $all = false): string
  {
    $str = '';
    if ($all) {
      if (!empty($this->dump)) {
        $str = implode("\n", $this->dump);
      }
    } else {
      if (!empty($this->output)) {
        $str = implode("\n", $this->output);
      }
    }

    return $str;
  }

  public function toFile(string $path, bool $all = false): void
  {
    if (!$path || !is_writable(dirname($path))) {
      throw new \RuntimeException('Dump output path is not valid.');
    }

    $dump = $this->toString($all);
    $existed = is_file($path);

    try {
      // a failed write is a warning and false, not an exception
      if (false === @file_put_contents($path, $dump)) {
        throw new \RuntimeException('cannot write ' . $path);
      }
      // a new file is readable, not world-writable (every dump used to be 0777); an
      // existing one keeps its mode
      if (!$existed) {
        $this->setPermissions($path, 0644);
      }
    } catch (\Throwable $e) {
      throw new \RuntimeException('Error dumping output: ' . $e->getMessage(), 0, $e);
    }
  }

  protected function setPermissions(string $path, int $mode): void
  {
    chmod($path, $mode);
  }

  public function add(string $message, string $tag = 'info'): void
  {
    // the tag is matched lower-cased ('ERROR' used to pass whatever the verbosity)
    $tag = strtolower($tag);

    // aligned on 8 columns, and never glued to the message (a 6+ letter tag was)
    $output = str_pad('[' . strtoupper($tag) . ']', 7, ' ', STR_PAD_RIGHT) . ' ' . $message;

    $this->dump[] = $output;

    if ($this->verbosity === Verbosity::NONE) {
      return;
    }

    $shouldOutput = match ($tag) {
      'step' => $this->verbosity->includes(Verbosity::STEP),
      'error' => $this->verbosity->includes(Verbosity::ERROR),
      'warn' => $this->verbosity->includes(Verbosity::WARN),
      'info' => $this->verbosity->includes(Verbosity::INFO),
      'dump' => $this->verbosity->includes(Verbosity::ALL),
      default => $this->verbosity !== Verbosity::NONE,
    };

    if (!$shouldOutput) {
      return;
    }

    $this->output[] = $output;

    if ('cli' === $this->mode) {
      echo $output . "\n";
    }
  }

  public function step(string $message): void
  {
    $this->add($message, 'step');
  }

  public function error(string $message): void
  {
    $this->add($message, 'error');
  }

  public function warn(string $message): void
  {
    $this->add($message, 'warn');
  }

  public function info(string $message): void
  {
    $this->add($message, 'info');
  }

  public function dump(string $message): void
  {
    $this->add($message, 'dump');
  }
}
