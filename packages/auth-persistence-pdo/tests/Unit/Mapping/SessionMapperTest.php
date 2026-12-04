<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit\Mapping;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Session\SessionToken;
use PhpAuth\Persistence\Pdo\Mapping\SessionMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionMapper::class)]
final class SessionMapperTest extends TestCase
{
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testMapsSessionToRow(): void
    {
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.000000', new DateTimeZone('UTC'));

        $row = SessionMapper::toRow($this->session($createdAt));

        self::assertSame(hash('sha256', self::TOKEN), $row['token_hash']);
        self::assertSame('2026-12-04 11:00:00.000000', $row['expires_at']);
        self::assertNull($row['revoked_at']);
    }

    public function testRoundTripOfActiveSession(): void
    {
        $session = $this->session(new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC')));

        $mapped = SessionMapper::toDomain(SessionMapper::toRow($session));

        self::assertTrue($mapped->id()->equals($session->id()));
        self::assertTrue($mapped->userId()->equals($session->userId()));
        self::assertTrue($mapped->tokenHash()->equals($session->tokenHash()));
        self::assertEquals($session->createdAt(), $mapped->createdAt());
        self::assertEquals($session->lastActivityAt(), $mapped->lastActivityAt());
        self::assertEquals($session->expiresAt(), $mapped->expiresAt());
        self::assertNull($mapped->revokedAt());
    }

    public function testRoundTripOfRevokedSession(): void
    {
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.000000', new DateTimeZone('UTC'));
        $session = $this->session($createdAt);
        $session->revoke($createdAt->modify('+5 minutes'));

        $mapped = SessionMapper::toDomain(SessionMapper::toRow($session));

        self::assertTrue($mapped->isRevoked());
        self::assertEquals($session->revokedAt(), $mapped->revokedAt());
    }

    private function session(DateTimeImmutable $createdAt): Session
    {
        return Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken(SessionToken::fromString(self::TOKEN)),
            $createdAt,
            SessionExpirationPolicy::create(3600, 1800),
        );
    }
}
