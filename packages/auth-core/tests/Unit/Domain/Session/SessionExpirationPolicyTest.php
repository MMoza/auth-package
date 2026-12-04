<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Session;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Session\InvalidSessionExpirationPolicyException;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionExpirationPolicy::class)]
final class SessionExpirationPolicyTest extends TestCase
{
    public function testDefaultPolicy(): void
    {
        $policy = SessionExpirationPolicy::default();

        self::assertSame(43200, $policy->absoluteLifetimeSeconds());
        self::assertSame(1800, $policy->idleTimeoutSeconds());
    }

    public function testCustomPolicy(): void
    {
        $policy = SessionExpirationPolicy::create(3600, 900);

        self::assertSame(3600, $policy->absoluteLifetimeSeconds());
        self::assertSame(900, $policy->idleTimeoutSeconds());
    }

    public function testIdleTimeoutMayEqualAbsoluteLifetime(): void
    {
        $policy = SessionExpirationPolicy::create(900, 900);

        self::assertSame(900, $policy->idleTimeoutSeconds());
    }

    public function testAbsoluteExpiryAddsLifetime(): void
    {
        $policy = SessionExpirationPolicy::create(3600, 900);
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.500000', new DateTimeZone('UTC'));

        $expiresAt = $policy->absoluteExpiresAt($createdAt);

        self::assertSame(3600, $expiresAt->getTimestamp() - $createdAt->getTimestamp());
        self::assertSame('500000', $expiresAt->format('u'));
    }

    public function testIdleExpiryAddsTimeout(): void
    {
        $policy = SessionExpirationPolicy::create(3600, 900);
        $lastActivityAt = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));

        $expiresAt = $policy->idleExpiresAt($lastActivityAt);

        self::assertSame('2026-12-04 10:15:00', $expiresAt->format('Y-m-d H:i:s'));
    }

    #[DataProvider('invalidDurations')]
    public function testRejectsInvalidDurations(int $absoluteLifetimeSeconds, int $idleTimeoutSeconds): void
    {
        $this->expectException(InvalidSessionExpirationPolicyException::class);

        SessionExpirationPolicy::create($absoluteLifetimeSeconds, $idleTimeoutSeconds);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function invalidDurations(): array
    {
        return [
            'zero absolute lifetime' => [0, 900],
            'negative absolute lifetime' => [-1, 900],
            'zero idle timeout' => [3600, 0],
            'negative idle timeout' => [3600, -1],
            'idle timeout above absolute lifetime' => [900, 901],
        ];
    }
}
