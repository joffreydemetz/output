<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Output;

/**
 * A buffered message log for command-line tools: tagged lines (`[STEP]`, `[ERROR]`,
 * `[WARN]`, `[INFO]`, `[DUMP]` or a custom tag), echoed on the command line and kept according
 * to the verbosity, plus a full copy of every line whatever the verbosity.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class Output implements \Stringable
{
    private readonly bool $echo;
    private Verbosity $verbosity = Verbosity::ALL;
    /** @var list<string> the lines the verbosity kept */
    private array $output = [];
    /** @var list<string> every line whatever the verbosity */
    private array $dump = [];

    /**
     * @param bool|null $echo echo each line as it is added, or only buffer it; null echoes
     *                        under the CLI SAPI
     */
    public function __construct(?bool $echo = null)
    {
        $this->echo = $echo ?? 'cli' === \PHP_SAPI;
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
     */
    public function setVerbosity(Verbosity $verbosity): self
    {
        $this->verbosity = $verbosity;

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
        return implode("\n", $all ? $this->dump : $this->output);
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
                @chmod($path, 0o644);
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Adds a line `[TAG]   message`: the tag upper-cased in brackets, padded to 7 columns,
     * then a space. The tag is matched lower-cased: 'step', 'error', 'warn', 'info' and
     * 'dump' follow the verbosity; any other tag is kept at every verbosity but NONE.
     */
    public function add(string $message, string $tag = 'info'): self
    {
        // the tag is matched lower-cased ('ERROR' used to pass whatever the verbosity)
        $tag = strtolower($tag);

        // aligned on 8 columns, and never glued to the message (a 6+ letter tag was)
        $output = str_pad('[' . strtoupper($tag) . ']', 7, ' ', STR_PAD_RIGHT) . ' ' . $message;

        $this->dump[] = $output;

        if ($this->verbosity === Verbosity::NONE) {
            return $this;
        }

        $shouldOutput = match ($tag) {
            'step' => $this->verbosity->includes(Verbosity::STEP),
            'error' => $this->verbosity->includes(Verbosity::ERROR),
            'warn' => $this->verbosity->includes(Verbosity::WARN),
            'info' => $this->verbosity->includes(Verbosity::INFO),
            'dump' => $this->verbosity->includes(Verbosity::ALL),
            default => true,
        };

        if (!$shouldOutput) {
            return $this;
        }

        $this->output[] = $output;

        if ($this->echo) {
            echo $output . "\n";
        }

        return $this;
    }

    /**
     * A step of the run: kept from verbosity STEP up.
     */
    public function step(string $message): self
    {
        return $this->add($message, 'step');
    }

    /**
     * An error: kept from verbosity ERROR up.
     */
    public function error(string $message): self
    {
        return $this->add($message, 'error');
    }

    /**
     * A warning: kept from verbosity WARN up.
     */
    public function warn(string $message): self
    {
        return $this->add($message, 'warn');
    }

    /**
     * Information: kept from verbosity INFO up.
     */
    public function info(string $message): self
    {
        return $this->add($message, 'info');
    }

    /**
     * Debug detail: kept at verbosity ALL only.
     */
    public function dump(string $message): self
    {
        return $this->add($message, 'dump');
    }
}
