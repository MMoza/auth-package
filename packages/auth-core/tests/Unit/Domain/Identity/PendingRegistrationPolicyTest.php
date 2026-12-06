<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PendingRegistrationPolicy::class)]
final class PendingRegistrationPolicyTest extends TestCase
{
    public function testDefaultRetainsTheAccountForSevenDays(): void
    {
        $policy = PendingRegistrationPolicy::default();

        self::assertSame(604800, $policy->retentionSeconds());
    }

    public function testRejectsARetentionShorterThanOneSecond(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PendingRegistrationPolicy::create(0);
    }

    public function testComputesTheInstantBeforeWhichTheAccountCanBeDeleted(): void
    {
        $now = new DateTimeImmutable('2026-12-11 10:00:00', new DateTimeZone('UTC'));
        $policy = PendingRegistrationPolicy::create(86400);

        $cutoff = $policy->purgeBefore($now);

        self::assertEquals(new DateTimeImmutable('2026-12-10 10:00:00', new DateTimeZone('UTC')), $cutoff);
    }
}
