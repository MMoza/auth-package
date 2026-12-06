<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EmailVerificationRequest::class)]
#[CoversClass(EmailVerificationPolicy::class)]
final class EmailVerificationRequestTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    public function testDefaultPolicyLastsOneDay(): void
    {
        self::assertSame(86400, EmailVerificationPolicy::default()->ttlSeconds());
    }

    public function testCreateKeepsEveryValue(): void
    {
        $request = $this->request(EmailVerificationPolicy::create(600));

        self::assertTrue($request->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertEquals($this->now, $request->requestedAt());
        self::assertEquals($this->now->modify('+600 seconds'), $request->expiresAt());
        self::assertFalse($request->isExpiredAt($this->now->modify('+599 seconds')));
        self::assertTrue($request->isExpiredAt($this->now->modify('+600 seconds')));
    }

    public function testPolicyRejectsNonPositiveLifetime(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EmailVerificationPolicy::create(0);
    }

    public function testReconstituteRejectsAnExpiryBeforeTheRequest(): void
    {
        $this->expectException(InvalidTimestampException::class);

        EmailVerificationRequest::reconstitute(
            UserId::fromString(self::USER_ID),
            $this->tokenHash(),
            $this->now,
            $this->now->modify('-1 second'),
        );
    }

    private function request(EmailVerificationPolicy $policy): EmailVerificationRequest
    {
        return EmailVerificationRequest::create(
            UserId::fromString(self::USER_ID),
            $this->tokenHash(),
            $this->now,
            $policy,
        );
    }

    private function tokenHash(): HashedEmailVerificationToken
    {
        return HashedEmailVerificationToken::fromToken(EmailVerificationToken::generate());
    }
}
