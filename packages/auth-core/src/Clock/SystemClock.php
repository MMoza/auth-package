<?php

declare(strict_types=1);

namespace PhpAuth\Core\Clock;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Contracts\Clock\ClockInterface;

/**
 * Clock based on the system time. It always returns UTC instants.
 */
final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
