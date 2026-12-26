<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Output;

use JDZ\Output\Verbosity;

/**
 * A buffered message log for command-line tools: tagged lines (`[STEP]`, `[ERROR]`,
 * `[WARN]`, `[INFO]`, `[DUMP]` or a custom tag), echoed in CLI mode and kept according
 * to the verbosity, plus a full copy of every line whatever the verbosity.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Output
{
    private string $mode;
    private Verbosity $verbosity = Verbosity::ALL;
    private array $output = []; // output messages based on verbosity
    private array $dump = [];   // all messages regardless of verbosity

    /**
     * @param string|null $mode 'cli' echoes each line as it is added; any other value only
     *                          buffers; null picks 'cli' under the CLI SAPI
     */
    public function __construct(?string $mode = null)
    {
        if (null === $mode) {
            $mode = 'cli' === \PHP_SAPI ? 'cli' : '';
        }
        $this->mode = $mode;
    }

    /**
     * The lines the verbosity kept, as toString().
     */
    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * Which lines are echoed and kept from now on (lines already added are not filtered
     * again).
     *
     * @param Verbosity|int $verbosity an int is a Verbosity value: 0, 1, 4, 8, 16 or 32
     *
     * @throws \ValueError for an int that is not a Verbosity value
     */
    public function setVerbosity(Verbosity|int $verbosity): self
    {
        $this->verbosity = $verbosity instanceof Verbosity
          ? $verbosity
          : Verbosity::from($verbosity);

        return $this;
    }

    /**
     * The current verbosity (ALL by default).
     */
    public function getVerbosity(): Verbosity
    {
        return $this->verbosity;
    }

    /**
     * The lines, one per line.
     *
     * @param bool $all every line whatever the verbosity, instead of the lines it kept
     */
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

    /**
     * Writes toString($all) to a file. A new file is created 0644 (best effort); an
     * existing one is overwritten and keeps its mode.
     *
     * @throws \RuntimeException when the path is empty, holds a NUL byte or is in a folder
     *                           that cannot be written, and when the write fails
     */
    public function toFile(string $path, bool $all = false): void
    {
        // a NUL byte: is_writable() and is_file() throw a ValueError on PHP 8.6
        if ('' === $path || str_contains($path, "\0") || !is_writable(dirname($path))) {
            throw new \RuntimeException('Dump output path is not valid.');
        }

        $dump = $this->toString($all);
        $existed = is_file($path);

        try {
            // a failed write is a warning and false, not an exception
            if (false === @file_put_contents($path, $dump)) {
                throw new \RuntimeException('cannot write ' . $path);
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException('Error dumping output: ' . $e->getMessage(), 0, $e);
        }

        // a new file is readable, not world-writable (every dump used to be 0777); an
        // existing one keeps its mode. The dump is written: a mode that cannot be set
        // does not fail it.
        if (!$existed) {
            try {
                $this->setPermissions($path, 0644);
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Sets a new dump file's mode; a seam for the tests.
     */
    protected function setPermissions(string $path, int $mode): void
    {
        @chmod($path, $mode);
    }

    /**
     * Adds a line `[TAG]   message`: the tag upper-cased in brackets, padded to 7 columns,
     * then a space. The tag is matched lower-cased: 'step', 'error', 'warn', 'info' and
     * 'dump' follow the verbosity; any other tag is kept at every verbosity but NONE.
     */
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

    /**
     * A step of the run: kept from verbosity STEP up.
     */
    public function step(string $message): void
    {
        $this->add($message, 'step');
    }

    /**
     * An error: kept from verbosity ERROR up.
     */
    public function error(string $message): void
    {
        $this->add($message, 'error');
    }

    /**
     * A warning: kept from verbosity WARN up.
     */
    public function warn(string $message): void
    {
        $this->add($message, 'warn');
    }

    /**
     * Information: kept from verbosity INFO up.
     */
    public function info(string $message): void
    {
        $this->add($message, 'info');
    }

    /**
     * Debug detail: kept at verbosity ALL only.
     */
    public function dump(string $message): void
    {
        $this->add($message, 'dump');
    }
}
