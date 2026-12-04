<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use DateInterval;
use DateTimeImmutable;
use PhpAuth\Core\Contracts\Clock\ClockInterface;

/**
 * Clock that returns a fixed instant, so tests never depend on the real time.
 */
final class FrozenClock implements ClockInterface
{
    public function __construct(private DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function set(DateTimeImmutable $now): void
    {
        $this->now = $now;
    }

    public function advance(DateInterval $interval): void
    {
        $this->now = $this->now->add($interval);
    }
}
