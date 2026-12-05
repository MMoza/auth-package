<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PasswordResetRequest::class)]
#[CoversClass(PasswordResetPolicy::class)]
final class PasswordResetRequestTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    public function testDefaultPolicyLastsThirtyMinutes(): void
    {
        self::assertSame(1800, PasswordResetPolicy::default()->ttlSeconds());
    }

    public function testCreateKeepsEveryValue(): void
    {
        $request = $this->request(PasswordResetPolicy::create(600));

        self::assertTrue($request->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertEquals($this->now, $request->requestedAt());
        self::assertEquals($this->now->modify('+600 seconds'), $request->expiresAt());
        self::assertFalse($request->isExpiredAt($this->now->modify('+599 seconds')));
        self::assertTrue($request->isExpiredAt($this->now->modify('+600 seconds')));
    }

    public function testPolicyRejectsNonPositiveLifetime(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PasswordResetPolicy::create(0);
    }

    public function testReconstituteRejectsAnExpiryBeforeTheRequest(): void
    {
        $this->expectException(InvalidTimestampException::class);

        PasswordResetRequest::reconstitute(
            UserId::fromString(self::USER_ID),
            $this->tokenHash(),
            $this->now,
            $this->now->modify('-1 second'),
        );
    }

    private function request(PasswordResetPolicy $policy): PasswordResetRequest
    {
        return PasswordResetRequest::create(
            UserId::fromString(self::USER_ID),
            $this->tokenHash(),
            $this->now,
            $policy,
        );
    }

    private function tokenHash(): HashedPasswordResetToken
    {
        return HashedPasswordResetToken::fromToken(PasswordResetToken::generate());
    }
}
