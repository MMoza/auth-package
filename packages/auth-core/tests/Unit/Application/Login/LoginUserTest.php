<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\Login;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Login\LoginUser;
use PhpAuth\Core\Application\Login\LoginUserRequest;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Core\Tests\Support\RecordingRateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LoginUser::class)]
final class LoginUserTest extends TestCase
{
    private const string EMAIL = 'user@example.com';
    private const string PASSWORD = 'correct horse battery staple';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';

    private OperationLog $log;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemorySessionRepository $sessions;

    private FakePasswordHasher $hasher;

    private FrozenClock $clock;

    private LoginUser $loginUser;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->users = new InMemoryUserRepository($this->log);
        $this->credentials = new InMemoryCredentialRepository($this->log);
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->hasher = new FakePasswordHasher($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->loginUser = $this->loginUserWith(null);
    }

    public function testStartsSessionWithTheHashOfTheReturnedToken(): void
    {
        $this->seedUser();

        $result = $this->loginUser->execute(new LoginUserRequest(self::EMAIL, self::PASSWORD));

        self::assertSame(
            ['users.findByEmail', 'credentials.findByUserId', 'hasher.verify', 'sessions.add'],
            $this->log->entries(),
        );
        self::assertCount(1, $this->sessions->all());

        $session = $this->sessions->all()[0];

        self::assertTrue($session->tokenHash()->equals(HashedSessionToken::fromToken($result->token)));
        self::assertTrue($session->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertTrue($result->userId->equals($session->userId()));
        self::assertEquals($this->clock->now(), $session->createdAt());
        self::assertEquals($this->clock->now()->modify('+3600 seconds'), $result->expiresAt);
    }

    public function testAcceptsEmailInDifferentCase(): void
    {
        $this->seedUser();

        $result = $this->loginUser->execute(new LoginUserRequest(' USER@Example.com ', self::PASSWORD));

        self::assertCount(1, $this->sessions->all());
        self::assertTrue($result->userId->equals(UserId::fromString(self::USER_ID)));
    }

    public function testRejectsUnknownEmailAfterADecoyVerification(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->loginUser->execute(new LoginUserRequest('unknown@example.com', self::PASSWORD));
        } finally {
            self::assertSame(
                ['users.findByEmail', 'hasher.hash', 'hasher.verify'],
                $this->log->entries(),
            );
            self::assertCount(0, $this->sessions->all());
        }
    }

    public function testRejectsWrongPassword(): void
    {
        $this->seedUser();

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->loginUser->execute(new LoginUserRequest(self::EMAIL, 'wrong password'));
        } finally {
            self::assertSame(
                ['users.findByEmail', 'credentials.findByUserId', 'hasher.verify'],
                $this->log->entries(),
            );
            self::assertCount(0, $this->sessions->all());
        }
    }

    public function testRejectsUserWithoutCredentialAfterADecoyVerification(): void
    {
        $this->seedUser(withCredential: false);

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->loginUser->execute(new LoginUserRequest(self::EMAIL, self::PASSWORD));
        } finally {
            self::assertSame(
                ['users.findByEmail', 'credentials.findByUserId', 'hasher.hash', 'hasher.verify'],
                $this->log->entries(),
            );
            self::assertCount(0, $this->sessions->all());
        }
    }

    public function testRejectsDisabledUserWithTheCorrectPassword(): void
    {
        $user = $this->seedUser();
        $user->disable($this->clock->now()->modify('+1 second'));
        $this->log->clear();

        $this->expectException(UserCannotAuthenticateException::class);

        try {
            $this->loginUser->execute(new LoginUserRequest(self::EMAIL, self::PASSWORD));
        } finally {
            self::assertSame(
                ['users.findByEmail', 'credentials.findByUserId', 'hasher.verify'],
                $this->log->entries(),
            );
            self::assertCount(0, $this->sessions->all());
        }
    }

    public function testUpdatesTheHashWhenItNeedsRehash(): void
    {
        $this->seedUser();
        $this->hasher->forceRehash = true;

        $this->loginUser->execute(new LoginUserRequest(self::EMAIL, self::PASSWORD));

        self::assertSame(
            [
                'users.findByEmail',
                'credentials.findByUserId',
                'hasher.verify',
                'hasher.hash',
                'credentials.update',
                'sessions.add',
            ],
            $this->log->entries(),
        );
        self::assertCount(1, $this->sessions->all());
    }

    public function testRejectsOversizedPasswordWithoutVerifyingIt(): void
    {
        $this->seedUser();
        $this->log->clear();

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->loginUser->execute(
                new LoginUserRequest(self::EMAIL, str_repeat('a', PlainPassword::MAX_LENGTH + 1)),
            );
        } finally {
            self::assertSame([], $this->log->entries());
            self::assertCount(0, $this->sessions->all());
        }
    }

    public function testConsumesTheRateLimiterWithTheNormalizedEmail(): void
    {
        $this->seedUser();
        $limiter = new RecordingRateLimiter();

        $this->loginUserWith($limiter)->execute(new LoginUserRequest(' USER@Example.com ', self::PASSWORD));

        self::assertSame(['login:user@example.com'], $limiter->keys());
    }

    public function testStopsWhenTheRateLimitIsExceeded(): void
    {
        $this->seedUser();
        $this->log->clear();
        $limiter = new RecordingRateLimiter(new TooManyAttemptsException('Too many attempts.'));

        $this->expectException(TooManyAttemptsException::class);

        try {
            $this->loginUserWith($limiter)->execute(new LoginUserRequest(self::EMAIL, self::PASSWORD));
        } finally {
            self::assertSame([], $this->log->entries());
            self::assertCount(0, $this->sessions->all());
        }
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
                HashedPassword::fromString('fake$' . self::PASSWORD),
                $now,
            ));
        }

        $this->log->clear();

        return $user;
    }

    private function loginUserWith(?RecordingRateLimiter $limiter): LoginUser
    {
        return new LoginUser(
            $this->users,
            $this->credentials,
            $this->sessions,
            $this->hasher,
            new RandomSessionTokenGenerator(),
            new UuidV7Generator($this->clock),
            $this->clock,
            SessionExpirationPolicy::create(3600, 1800),
            $limiter,
        );
    }
}
