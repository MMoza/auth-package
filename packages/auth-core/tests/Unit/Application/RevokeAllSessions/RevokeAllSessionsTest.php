<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\RevokeAllSessions;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\RevokeAllSessions\RevokeAllSessions;
use PhpAuth\Core\Application\RevokeAllSessions\RevokeAllSessionsRequest;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RevokeAllSessions::class)]
final class RevokeAllSessionsTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';

    private OperationLog $log;

    private InMemorySessionRepository $sessions;

    private FrozenClock $clock;

    private RevokeAllSessions $revokeAllSessions;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->revokeAllSessions = new RevokeAllSessions($this->sessions, $this->clock);
    }

    public function testRevokesEveryActiveSessionOfTheUser(): void
    {
        $first = $this->seedSession(self::USER_ID, '0193a5f0-0000-7000-8000-000000000010');
        $second = $this->seedSession(self::USER_ID, '0193a5f0-0000-7000-8000-000000000011');
        $other = $this->seedSession(self::OTHER_USER_ID, '0193a5f0-0000-7000-8000-000000000012');
        $this->log->clear();

        $revoked = $this->revokeAllSessions->execute(new RevokeAllSessionsRequest(self::USER_ID));

        self::assertSame(2, $revoked);
        self::assertSame(['sessions.revokeAllForUser'], $this->log->entries());
        self::assertTrue($first->isRevoked());
        self::assertTrue($second->isRevoked());
        self::assertFalse($other->isRevoked());
    }

    public function testDoesNotCountAlreadyRevokedSessions(): void
    {
        $session = $this->seedSession(self::USER_ID, '0193a5f0-0000-7000-8000-000000000010');
        $session->revoke($this->clock->now());
        $this->log->clear();

        self::assertSame(0, $this->revokeAllSessions->execute(new RevokeAllSessionsRequest(self::USER_ID)));
    }

    private function seedSession(string $userId, string $sessionId): Session
    {
        $session = Session::start(
            SessionId::fromString($sessionId),
            UserId::fromString($userId),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->clock->now(),
            SessionExpirationPolicy::create(3600, 1800),
        );

        $this->sessions->add($session);

        return $session;
    }
}
