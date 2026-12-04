<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\RevokeSession;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Exception\SessionNotFoundException;
use PhpAuth\Core\Application\RevokeSession\RevokeSession;
use PhpAuth\Core\Application\RevokeSession\RevokeSessionRequest;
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

#[CoversClass(RevokeSession::class)]
final class RevokeSessionTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string UNKNOWN_SESSION_ID = '0193a5f0-0000-7000-8000-000000000099';

    private OperationLog $log;

    private InMemorySessionRepository $sessions;

    private FrozenClock $clock;

    private RevokeSession $revokeSession;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->revokeSession = new RevokeSession($this->sessions, $this->clock);
        $this->seedSession();
    }

    public function testRevokesOwnSession(): void
    {
        $this->revokeSession->execute(new RevokeSessionRequest(self::USER_ID, self::SESSION_ID));

        self::assertSame(['sessions.findById', 'sessions.update'], $this->log->entries());
        self::assertTrue($this->sessions->all()[0]->isRevoked());
        self::assertEquals($this->clock->now(), $this->sessions->all()[0]->revokedAt());
    }

    public function testRejectsSessionOfAnotherUser(): void
    {
        $this->expectException(SessionNotFoundException::class);

        try {
            $this->revokeSession->execute(new RevokeSessionRequest(self::OTHER_USER_ID, self::SESSION_ID));
        } finally {
            self::assertSame(['sessions.findById'], $this->log->entries());
            self::assertFalse($this->sessions->all()[0]->isRevoked());
        }
    }

    public function testRejectsUnknownSession(): void
    {
        $this->expectException(SessionNotFoundException::class);

        try {
            $this->revokeSession->execute(new RevokeSessionRequest(self::USER_ID, self::UNKNOWN_SESSION_ID));
        } finally {
            self::assertSame(['sessions.findById'], $this->log->entries());
            self::assertFalse($this->sessions->all()[0]->isRevoked());
        }
    }

    public function testIgnoresAlreadyRevokedSession(): void
    {
        $this->revokeSession->execute(new RevokeSessionRequest(self::USER_ID, self::SESSION_ID));
        $revokedAt = $this->sessions->all()[0]->revokedAt();
        $this->clock->set($this->clock->now()->modify('+1 hour'));
        $this->log->clear();

        $this->revokeSession->execute(new RevokeSessionRequest(self::USER_ID, self::SESSION_ID));

        self::assertSame(['sessions.findById'], $this->log->entries());
        self::assertEquals($revokedAt, $this->sessions->all()[0]->revokedAt());
    }

    private function seedSession(): void
    {
        $this->sessions->add(Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->clock->now(),
            SessionExpirationPolicy::create(3600, 1800),
        ));

        $this->log->clear();
    }
}
