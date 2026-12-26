<?php

declare(strict_types=1);

namespace JDZ\Output;

use JDZ\Output\Tests\ChmodSpy;

/**
 * Output calls chmod() from this namespace, so this one answers instead of PHP's: it records
 * the call (a mode does not read back on Windows), or throws when the test asks for it.
 */
function chmod(string $path, int $mode): bool
{
    ChmodSpy::$calls[] = [$path, $mode];
    if (null !== ChmodSpy::$throws) {
        throw ChmodSpy::$throws;
    }

    return true;
}
