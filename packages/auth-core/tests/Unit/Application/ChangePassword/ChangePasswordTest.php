<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\ChangePassword;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\ChangePassword\ChangePassword;
use PhpAuth\Core\Application\ChangePassword\ChangePasswordRequest;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(ChangePassword::class)]
final class ChangePasswordTest extends TestCase
{
    private const string EMAIL = 'user@example.com';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string CURRENT_PASSWORD = 'correct horse battery staple';
    private const string NEW_PASSWORD = 'another correct horse battery';

    private OperationLog $log;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemorySessionRepository $sessions;

    private FakePasswordHasher $hasher;

    private FrozenClock $clock;

    private ChangePassword $changePassword;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->users = new InMemoryUserRepository($this->log);
        $this->credentials = new InMemoryCredentialRepository($this->log);
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->hasher = new FakePasswordHasher($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->changePassword = new ChangePassword(
            $this->users,
            $this->credentials,
            $this->sessions,
            $this->hasher,
            $this->clock,
            new InMemoryTransactionManager($this->log),
        );
    }

    public function testUpdatesTheHashAndRevokesEverySession(): void
    {
        $this->seedUser();
        $session = $this->seedSession();

        $this->changePassword->execute($this->request());

        self::assertSame(
            [
                'users.findById',
                'credentials.findByUserId',
                'hasher.verify',
                'hasher.hash',
                'transaction.begin',
                'credentials.update',
                'sessions.revokeAllForUser',
                'transaction.commit',
            ],
            $this->log->entries(),
        );
        self::assertSame('fake$' . self::NEW_PASSWORD, $this->credentials->all()[0]->passwordHash()->toString());
        self::assertTrue($session->isRevoked());
        self::assertEquals($this->clock->now(), $this->credentials->all()[0]->updatedAt());
    }

    public function testRollsBackWhenRevocationFails(): void
    {
        $this->seedUser();
        $this->seedSession();
        $this->sessions->failNextRevokeAllWith(new RuntimeException('Storage is unavailable.'));

        $this->expectException(RuntimeException::class);

        try {
            $this->changePassword->execute($this->request());
        } finally {
            self::assertSame(
                [
                    'users.findById',
                    'credentials.findByUserId',
                    'hasher.verify',
                    'hasher.hash',
                    'transaction.begin',
                    'credentials.update',
                    'sessions.revokeAllForUser',
                    'transaction.rollback',
                ],
                $this->log->entries(),
            );
        }
    }

    public function testRejectsWrongCurrentPassword(): void
    {
        $this->seedUser();
        $this->seedSession();

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->changePassword->execute(new ChangePasswordRequest(self::USER_ID, 'wrong password', self::NEW_PASSWORD));
        } finally {
            self::assertSame(['users.findById', 'credentials.findByUserId', 'hasher.verify'], $this->log->entries());
            self::assertFalse($this->sessions->all()[0]->isRevoked());
        }
    }

    public function testRejectsOversizedCurrentPasswordWithoutVerifyingIt(): void
    {
        $this->seedUser();

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->changePassword->execute(new ChangePasswordRequest(
                self::USER_ID,
                str_repeat('a', PlainPassword::MAX_LENGTH + 1),
                self::NEW_PASSWORD,
            ));
        } finally {
            self::assertSame(['users.findById', 'credentials.findByUserId'], $this->log->entries());
        }
    }

    public function testRejectsUserWithoutCredential(): void
    {
        $this->seedUser(withCredential: false);

        $this->expectException(InvalidCredentialsException::class);

        $this->changePassword->execute($this->request());
    }

    public function testRejectsUnknownUser(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->changePassword->execute($this->request());
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->seedUser();
        $user->disable($this->clock->now());
        $this->log->clear();

        $this->expectException(UserCannotAuthenticateException::class);

        $this->changePassword->execute($this->request());
    }

    public function testRejectsNewPasswordThatDoesNotMeetThePolicy(): void
    {
        $this->seedUser();
        $this->seedSession();

        $this->expectException(InvalidPasswordException::class);

        try {
            $this->changePassword->execute(new ChangePasswordRequest(self::USER_ID, self::CURRENT_PASSWORD, 'short'));
        } finally {
            self::assertSame(['users.findById', 'credentials.findByUserId', 'hasher.verify'], $this->log->entries());
            self::assertSame('fake$' . self::CURRENT_PASSWORD, $this->credentials->all()[0]->passwordHash()->toString());
        }
    }

    private function request(): ChangePasswordRequest
    {
        return new ChangePasswordRequest(self::USER_ID, self::CURRENT_PASSWORD, self::NEW_PASSWORD);
    }

    private function seedUser(bool $withCredential = true): User
    {
        $now = $this->clock->now();
        $user = User::register(UserId::fromString(self::USER_ID), Email::fromString(self::EMAIL), $now);
        $this->users->add($user);

        if ($withCredential) {
            $this->credentials->add(Credential::create(
                CredentialId::fromString(self::CREDENTIAL_ID),
                $user->id(),
                HashedPassword::fromString('fake$' . self::CURRENT_PASSWORD),
                $now,
            ));
        }

        $this->log->clear();

        return $user;
    }

    private function seedSession(): Session
    {
        $session = Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->clock->now(),
            SessionExpirationPolicy::create(3600, 1800),
        );

        $this->sessions->add($session);
        $this->log->clear();

        return $session;
    }
}
