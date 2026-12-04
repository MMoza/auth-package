<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Session;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Session\SessionNotValidException;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Session::class)]
final class SessionTest extends TestCase
{
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private SessionExpirationPolicy $policy;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->policy = SessionExpirationPolicy::create(3600, 1800);
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    public function testStartInitializesTimestamps(): void
    {
        $session = $this->startSession($this->policy);

        self::assertEquals($this->now, $session->createdAt());
        self::assertEquals($this->now, $session->lastActivityAt());
        self::assertEquals($this->now->modify('+3600 seconds'), $session->expiresAt());
        self::assertNull($session->revokedAt());
        self::assertFalse($session->isRevoked());
        self::assertTrue($session->isValidAt($this->now, $this->policy));
    }

    public function testExposesIdentityAndTokenHash(): void
    {
        $tokenHash = HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate());

        $session = Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            $tokenHash,
            $this->now,
            $this->policy,
        );

        self::assertTrue($session->id()->equals(SessionId::fromString(self::SESSION_ID)));
        self::assertTrue($session->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertTrue($session->tokenHash()->equals($tokenHash));
    }

    public function testIsValidUntilAbsoluteExpiry(): void
    {
        $policy = SessionExpirationPolicy::create(3600, 3600);
        $session = $this->startSession($policy);

        self::assertTrue($session->isValidAt($this->now->modify('+3599 seconds'), $policy));
        self::assertFalse($session->isValidAt($this->now->modify('+3600 seconds'), $policy));
    }

    public function testIsValidUntilIdleTimeoutElapses(): void
    {
        $session = $this->startSession($this->policy);

        self::assertTrue($session->isValidAt($this->now->modify('+1799 seconds'), $this->policy));
        self::assertFalse($session->isValidAt($this->now->modify('+1800 seconds'), $this->policy));
        self::assertTrue($session->isExpiredAt($this->now->modify('+1800 seconds'), $this->policy));
    }

    public function testActivityExtendsIdleWindow(): void
    {
        $session = $this->startSession($this->policy);

        $session->recordActivity($this->now->modify('+1000 seconds'), $this->policy);

        self::assertEquals($this->now->modify('+1000 seconds'), $session->lastActivityAt());
        self::assertTrue($session->isValidAt($this->now->modify('+2799 seconds'), $this->policy));
        self::assertFalse($session->isValidAt($this->now->modify('+2800 seconds'), $this->policy));
    }

    public function testActivityDoesNotExtendAbsoluteExpiry(): void
    {
        $session = $this->startSession($this->policy);
        $session->recordActivity($this->now->modify('+1000 seconds'), $this->policy);

        self::assertFalse($session->isValidAt($this->now->modify('+3600 seconds'), $this->policy));
    }

    public function testActivityNeverMovesLastActivityBackwards(): void
    {
        $session = $this->startSession($this->policy);
        $session->recordActivity($this->now->modify('+1000 seconds'), $this->policy);

        $session->recordActivity($this->now->modify('+500 seconds'), $this->policy);

        self::assertEquals($this->now->modify('+1000 seconds'), $session->lastActivityAt());
    }

    public function testActivityOnExpiredSessionThrows(): void
    {
        $session = $this->startSession($this->policy);

        $this->expectException(SessionNotValidException::class);

        $session->recordActivity($this->now->modify('+3600 seconds'), $this->policy);
    }

    public function testActivityOnRevokedSessionThrows(): void
    {
        $session = $this->startSession($this->policy);
        $session->revoke($this->now->modify('+10 seconds'));

        $this->expectException(SessionNotValidException::class);

        $session->recordActivity($this->now->modify('+20 seconds'), $this->policy);
    }

    public function testRevokeMakesSessionInvalid(): void
    {
        $session = $this->startSession($this->policy);
        $revokedAt = $this->now->modify('+10 seconds');

        $session->revoke($revokedAt);

        self::assertTrue($session->isRevoked());
        self::assertEquals($revokedAt, $session->revokedAt());
        self::assertFalse($session->isValidAt($this->now->modify('+20 seconds'), $this->policy));
        self::assertFalse($session->isExpiredAt($this->now->modify('+20 seconds'), $this->policy));
    }

    public function testRevokeIsIdempotent(): void
    {
        $session = $this->startSession($this->policy);
        $revokedAt = $this->now->modify('+10 seconds');

        $session->revoke($revokedAt);
        $session->revoke($this->now->modify('+20 seconds'));

        self::assertEquals($revokedAt, $session->revokedAt());
    }

    public function testRevokeRejectsInstantEarlierThanCreation(): void
    {
        $session = $this->startSession($this->policy);

        $this->expectException(InvalidTimestampException::class);

        $session->revoke($this->now->modify('-1 second'));
    }

    public function testReconstitutePreservesState(): void
    {
        $lastActivityAt = $this->now->modify('+100 seconds');
        $expiresAt = $this->now->modify('+3600 seconds');
        $revokedAt = $this->now->modify('+200 seconds');

        $session = Session::reconstitute(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->now,
            $lastActivityAt,
            $expiresAt,
            $revokedAt,
        );

        self::assertEquals($this->now, $session->createdAt());
        self::assertEquals($lastActivityAt, $session->lastActivityAt());
        self::assertEquals($expiresAt, $session->expiresAt());
        self::assertEquals($revokedAt, $session->revokedAt());
    }

    #[DataProvider('invalidStates')]
    public function testReconstituteRejectsInvalidState(
        DateTimeImmutable $lastActivityAt,
        DateTimeImmutable $expiresAt,
        ?DateTimeImmutable $revokedAt,
    ): void {
        $this->expectException(InvalidTimestampException::class);

        Session::reconstitute(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->now,
            $lastActivityAt,
            $expiresAt,
            $revokedAt,
        );
    }

    /**
     * @return array<string, array{DateTimeImmutable, DateTimeImmutable, ?DateTimeImmutable}>
     */
    public static function invalidStates(): array
    {
        $now = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));

        return [
            'expiresAt equal to createdAt' => [$now, $now, null],
            'expiresAt before createdAt' => [$now, $now->modify('-1 second'), null],
            'lastActivityAt before createdAt' => [$now->modify('-1 second'), $now->modify('+3600 seconds'), null],
            'lastActivityAt equal to expiresAt' => [$now->modify('+3600 seconds'), $now->modify('+3600 seconds'), null],
            'revokedAt before createdAt' => [$now, $now->modify('+3600 seconds'), $now->modify('-1 second')],
        ];
    }

    private function startSession(SessionExpirationPolicy $policy): Session
    {
        return Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->now,
            $policy,
        );
    }
}
