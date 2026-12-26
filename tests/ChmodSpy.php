<?php

declare(strict_types=1);

namespace JDZ\Output\Tests;

final class ChmodSpy
{
    /** @var list<array{string, int}> */
    public static array $calls = [];

    public static ?\Throwable $throws = null;

    public static function reset(): void
    {
        self::$calls = [];
        self::$throws = null;
    }
}
