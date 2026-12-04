<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\Logout;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Logout\LogoutUser;
use PhpAuth\Core\Application\Logout\LogoutUserRequest;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Session\SessionToken;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LogoutUser::class)]
final class LogoutUserTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';

    private OperationLog $log;

    private InMemorySessionRepository $sessions;

    private FrozenClock $clock;

    private LogoutUser $logoutUser;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->logoutUser = new LogoutUser($this->sessions, $this->clock);
    }

    public function testRevokesTheSession(): void
    {
        $token = $this->seedSession();

        $this->logoutUser->execute(new LogoutUserRequest($token->toString()));

        self::assertSame(['sessions.findByTokenHash', 'sessions.update'], $this->log->entries());
        self::assertTrue($this->sessions->all()[0]->isRevoked());
        self::assertEquals($this->clock->now(), $this->sessions->all()[0]->revokedAt());
    }

    public function testRevokesExpiredSession(): void
    {
        $token = $this->seedSession($this->clock->now()->modify('-3600 seconds'));

        $this->logoutUser->execute(new LogoutUserRequest($token->toString()));

        self::assertTrue($this->sessions->all()[0]->isRevoked());
    }

    public function testIgnoresMalformedToken(): void
    {
        $this->seedSession();

        $this->logoutUser->execute(new LogoutUserRequest('not-a-token'));

        self::assertSame([], $this->log->entries());
        self::assertFalse($this->sessions->all()[0]->isRevoked());
    }

    public function testIgnoresUnknownToken(): void
    {
        $this->seedSession();
        $other = (new RandomSessionTokenGenerator())->generate();

        $this->logoutUser->execute(new LogoutUserRequest($other->toString()));

        self::assertSame(['sessions.findByTokenHash'], $this->log->entries());
        self::assertFalse($this->sessions->all()[0]->isRevoked());
    }

    public function testIgnoresAlreadyRevokedSession(): void
    {
        $token = $this->seedSession();
        $this->logoutUser->execute(new LogoutUserRequest($token->toString()));
        $revokedAt = $this->sessions->all()[0]->revokedAt();
        $this->clock->set($this->clock->now()->modify('+1 hour'));
        $this->log->clear();

        $this->logoutUser->execute(new LogoutUserRequest($token->toString()));

        self::assertSame(['sessions.findByTokenHash'], $this->log->entries());
        self::assertEquals($revokedAt, $this->sessions->all()[0]->revokedAt());
    }

    private function seedSession(?DateTimeImmutable $createdAt = null): SessionToken
    {
        $createdAt ??= $this->clock->now();
        $token = (new RandomSessionTokenGenerator())->generate();

        $this->sessions->add(Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken($token),
            $createdAt,
            SessionExpirationPolicy::create(3600, 1800),
        ));

        $this->log->clear();

        return $token;
    }
}
