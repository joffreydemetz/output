<?php

declare(strict_types=1);

namespace JDZ\Output\Tests;

use JDZ\Output\Output;
use JDZ\Output\Verbosity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/chmod.php';

#[CoversClass(Output::class)]
class OutputTest extends TestCase
{
    private const ALL_LINES = [
        '[STEP]  Step message',
        '[ERROR] Error message',
        '[WARN]  Warning message',
        '[INFO]  Info message',
        '[DUMP]  Debug message',
        '[NOTE]  Custom message',
    ];

    private ?string $dir = null;

    protected function setUp(): void
    {
        ChmodSpy::reset();
    }

    protected function tearDown(): void
    {
        if (null !== $this->dir) {
            foreach (glob($this->dir . '/*') ?: [] as $file) {
                is_dir($file) ? rmdir($file) : unlink($file);
            }
            rmdir($this->dir);
        }
    }

    private function tempDir(): string
    {
        $this->dir ??= sys_get_temp_dir() . '/jdz-output-' . bin2hex(random_bytes(6));
        if (!is_dir($this->dir)) {
            mkdir($this->dir);
        }

        return $this->dir;
    }

    /** one message through every helper, plus a custom tag, without echo */
    private static function filled(Verbosity $verbosity): Output
    {
        return (new Output(false))
            ->setVerbosity($verbosity)
            ->step('Step message')
            ->error('Error message')
            ->warn('Warning message')
            ->info('Info message')
            ->dump('Debug message')
            ->add('Custom message', 'note');
    }

    public static function verbosities(): array
    {
        [$step, $error, $warn, $info, $dump, $custom] = self::ALL_LINES;

        return [
            'NONE' => [Verbosity::NONE, []],
            'STEP' => [Verbosity::STEP, [$step, $custom]],
            'ERROR' => [Verbosity::ERROR, [$step, $error, $custom]],
            'WARN' => [Verbosity::WARN, [$step, $error, $warn, $custom]],
            'INFO' => [Verbosity::INFO, [$step, $error, $warn, $info, $custom]],
            'ALL' => [Verbosity::ALL, self::ALL_LINES],
        ];
    }

    /**
     * The filtered output keeps the tags the verbosity includes (a custom tag
     * passes unless the verbosity is NONE); the full dump keeps everything.
     */
    #[DataProvider('verbosities')]
    public function testTheVerbosityFiltersTheOutputNotTheDump(Verbosity $verbosity, array $lines): void
    {
        $output = self::filled($verbosity);

        $this->assertSame(implode("\n", $lines), $output->toString());
        $this->assertSame(implode("\n", $lines), (string) $output);
        $this->assertSame(implode("\n", self::ALL_LINES), $output->toString(true));
    }

    public function testTheVerbosityIsAllByDefault(): void
    {
        $this->assertSame(Verbosity::ALL, (new Output(false))->getVerbosity());
        $this->assertSame(Verbosity::INFO, (new Output(false))->setVerbosity(Verbosity::INFO)->getVerbosity());
    }

    /** a line below the verbosity returns the Output too */
    public function testEveryCallReturnsTheOutput(): void
    {
        $output = new Output(false);

        $this->assertSame($output, $output->setVerbosity(Verbosity::NONE));
        $this->assertSame($output, $output->add('Not shown'));
        $this->assertSame($output, $output->setVerbosity(Verbosity::ALL)->add('Shown'));
    }

    public function testEchoPrintsEachShownMessage(): void
    {
        $output = (new Output(true))->setVerbosity(Verbosity::ERROR);

        $this->expectOutputString("[STEP]  Started\n[ERROR] Failed\n");

        $output->step('Started');
        $output->error('Failed');
        $output->info('Not shown');
    }

    public function testItEchoesByDefaultOnTheCommandLine(): void
    {
        $this->expectOutputString("[INFO]  Hello\n");

        (new Output())->info('Hello');
    }

    public function testToFileWritesTheFilteredOrTheFullOutput(): void
    {
        $dir = $this->tempDir();
        $output = self::filled(Verbosity::WARN);

        $output->toFile($dir . '/filtered.log');
        $output->toFile($dir . '/all.log', true);

        $this->assertSame($output->toString(), file_get_contents($dir . '/filtered.log'));
        $this->assertSame($output->toString(true), file_get_contents($dir . '/all.log'));
    }

    public static function invalidPaths(): array
    {
        return [
            'an empty path' => [''],
            'a missing folder' => ['/jdz-output-no-such-folder/sub/out.log'],
        ];
    }

    #[DataProvider('invalidPaths')]
    public function testToFileRefusesAPathItCannotWrite(string $path): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Dump output path is not valid.');

        (new Output(false))->toFile($path);
    }

    /**
     * file_put_contents() fails with a warning and false, not an exception: a
     * failed write used to pass silently.
     */
    public function testToFileThrowsWhenTheWriteFails(): void
    {
        $path = $this->tempDir() . '/a-folder';
        mkdir($path);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Error dumping output: cannot write ' . $path);

        (new Output(false))->toFile($path);
    }

    /**
     * The tag was padded to 8 characters: a tag of six letters or more was glued
     * to its message ("[CUSTOM]Custom message").
     */
    public function testALongTagIsSeparatedFromItsMessage(): void
    {
        $output = new Output(false);
        $output->add('Custom message', 'custom');
        $output->add('Info message');

        $this->assertSame("[CUSTOM] Custom message\n[INFO]  Info message", $output->toString());
    }

    // --- 2.0.3 ---

    /** every dump was chmod 0777 (world-writable): a new file is 0644 */
    public function testANewDumpFileIsReadableNotWorldWritable(): void
    {
        $path = $this->tempDir() . '/new.log';

        (new Output(false))->toFile($path);

        $this->assertSame([[$path, 0o644]], ChmodSpy::$calls);
    }

    public function testAnExistingDumpFileKeepsItsPermissions(): void
    {
        $path = $this->tempDir() . '/existing.log';
        file_put_contents($path, 'old');

        (new Output(false))->info('new')->toFile($path);

        $this->assertSame([], ChmodSpy::$calls);
        $this->assertSame('[INFO]  new', file_get_contents($path));
    }

    public static function taggedCases(): array
    {
        return [
            'ERROR below the error verbosity' => ['ERROR', Verbosity::STEP, false],
            'Error at the error verbosity' => ['Error', Verbosity::ERROR, true],
            'DUMP below the dump verbosity' => ['DUMP', Verbosity::INFO, false],
            'WARN at the warn verbosity' => ['WARN', Verbosity::WARN, true],
        ];
    }

    /** add($m, 'ERROR') passed whatever the verbosity: the tag is matched lower-cased */
    #[DataProvider('taggedCases')]
    public function testATagIsMatchedWhateverItsCase(string $tag, Verbosity $verbosity, bool $shown): void
    {
        $output = (new Output(false))->setVerbosity($verbosity);
        $output->add('message', $tag);

        $line = str_pad('[' . strtoupper($tag) . ']', 7) . ' message';
        $this->assertSame($shown ? $line : '', $output->toString());
        $this->assertSame($line, $output->toString(true));
    }

    // --- 2.1.0 ---

    /**
     * PHP 8.6: is_file() and is_writable() throw a ValueError on a NUL byte; the path is
     * refused like any other invalid one, on every version.
     */
    public function testANulByteInThePathIsRefusedOnEveryVersion(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Dump output path is not valid.');

        (new Output(false))->toFile($this->tempDir() . "/a\0b.log");
    }

    /** '0' is a valid file name: it was refused with the empty path */
    public function testAFileNamedZeroIsWritten(): void
    {
        $cwd = getcwd();
        chdir($this->tempDir());
        try {
            $output = new Output(false);
            $output->info('zero');
            $output->toFile('0');

            $this->assertSame('[INFO]  zero', file_get_contents('0'));
        } finally {
            chdir($cwd);
        }
    }

    /**
     * The file is written before its mode is set: a failed chmod (under an error handler
     * that throws on warnings) was reported as a failed dump.
     */
    public function testAFailedChmodDoesNotFailAWrittenDump(): void
    {
        $path = $this->tempDir() . '/chmod.log';
        ChmodSpy::$throws = new \ErrorException('chmod(): Operation not permitted');

        (new Output(false))->info('kept')->toFile($path);

        $this->assertCount(1, ChmodSpy::$calls);
        $this->assertSame('[INFO]  kept', file_get_contents($path));
    }
}
