<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Clock;

use PhpAuth\Core\Clock\SystemClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SystemClock::class)]
final class SystemClockTest extends TestCase
{
    public function testReturnsUtcInstant(): void
    {
        $now = (new SystemClock())->now();

        self::assertSame('UTC', $now->format('e'));
    }

    public function testReturnsCurrentTime(): void
    {
        $before = time();

        $timestamp = (new SystemClock())->now()->getTimestamp();

        $after = time();

        self::assertGreaterThanOrEqual($before, $timestamp);
        self::assertLessThanOrEqual($after, $timestamp);
    }
}
