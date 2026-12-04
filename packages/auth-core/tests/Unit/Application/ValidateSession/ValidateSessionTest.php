<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\ValidateSession;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\ValidateSession\ValidateSession;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionRequest;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Session\SessionToken;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ValidateSession::class)]
final class ValidateSessionTest extends TestCase
{
    private const string EMAIL = 'user@example.com';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';

    private OperationLog $log;

    private InMemoryUserRepository $users;

    private InMemorySessionRepository $sessions;

    private FrozenClock $clock;

    private ValidateSession $validateSession;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->users = new InMemoryUserRepository($this->log);
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->validateSession = new ValidateSession(
            $this->users,
            $this->sessions,
            $this->clock,
            SessionExpirationPolicy::create(3600, 1800),
        );
    }

    public function testValidatesSessionAndRecordsActivity(): void
    {
        $token = $this->seedSession($this->clock->now()->modify('-1000 seconds'));

        $result = $this->validateSession->execute(new ValidateSessionRequest($token->toString()));

        self::assertNotNull($result);
        self::assertTrue($result->userId->equals(UserId::fromString(self::USER_ID)));
        self::assertTrue($result->sessionId->equals(SessionId::fromString(self::SESSION_ID)));
        self::assertEquals($this->clock->now()->modify('+2600 seconds'), $result->expiresAt);
        self::assertSame(
            ['sessions.findByTokenHash', 'users.findById', 'sessions.update'],
            $this->log->entries(),
        );
        self::assertEquals($this->clock->now(), $this->sessions->all()[0]->lastActivityAt());
    }

    public function testRejectsMalformedTokenWithoutLookingItUp(): void
    {
        $this->seedSession();

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest('not-a-token')));
        self::assertSame([], $this->log->entries());
    }

    public function testRejectsUnknownToken(): void
    {
        $this->seedSession();
        $other = (new RandomSessionTokenGenerator())->generate();

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest($other->toString())));
        self::assertSame(['sessions.findByTokenHash'], $this->log->entries());
    }

    public function testRejectsRevokedSession(): void
    {
        $token = $this->seedSession();
        $this->sessions->all()[0]->revoke($this->clock->now());
        $this->log->clear();

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest($token->toString())));
        self::assertSame(['sessions.findByTokenHash'], $this->log->entries());
    }

    public function testRejectsSessionExpiredByAbsoluteLifetime(): void
    {
        $token = $this->seedSession($this->clock->now()->modify('-3600 seconds'));

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest($token->toString())));
    }

    public function testRejectsSessionExpiredByInactivity(): void
    {
        $token = $this->seedSession($this->clock->now()->modify('-1800 seconds'));

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest($token->toString())));
    }

    public function testRejectsSessionOfDisabledUser(): void
    {
        $token = $this->seedSession();
        $this->users->all()[0]->disable($this->clock->now());
        $this->log->clear();

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest($token->toString())));
        self::assertSame(['sessions.findByTokenHash', 'users.findById'], $this->log->entries());
    }

    public function testRejectsSessionWithoutUser(): void
    {
        $token = $this->seedSession(withUser: false);

        self::assertNull($this->validateSession->execute(new ValidateSessionRequest($token->toString())));
    }

    private function seedSession(?DateTimeImmutable $createdAt = null, bool $withUser = true): SessionToken
    {
        $createdAt ??= $this->clock->now();
        $userId = UserId::fromString(self::USER_ID);

        if ($withUser) {
            $this->users->add(User::register($userId, Email::fromString(self::EMAIL), $createdAt));
        }

        $token = (new RandomSessionTokenGenerator())->generate();
        $this->sessions->add(Session::start(
            SessionId::fromString(self::SESSION_ID),
            $userId,
            HashedSessionToken::fromToken($token),
            $createdAt,
            SessionExpirationPolicy::create(3600, 1800),
        ));

        $this->log->clear();

        return $token;
    }
}
