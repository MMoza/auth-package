<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\Register;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\Register\RegisterUser;
use PhpAuth\Core\Application\Register\RegisterUserRequest;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Core\Tests\Support\RecordingRateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RegisterUser::class)]
final class RegisterUserTest extends TestCase
{
    private const string PASSWORD = 'correct horse battery staple';

    private OperationLog $log;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private FakePasswordHasher $hasher;

    private FrozenClock $clock;

    private RegisterUser $registerUser;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->users = new InMemoryUserRepository($this->log);
        $this->credentials = new InMemoryCredentialRepository($this->log);
        $this->hasher = new FakePasswordHasher($this->log);
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->registerUser = new RegisterUser(
            $this->users,
            $this->credentials,
            $this->hasher,
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager($this->log),
        );
    }

    public function testPersistsUserAndCredentialInsideATransaction(): void
    {
        $this->registerUser->execute(new RegisterUserRequest('user@example.com', self::PASSWORD));

        self::assertSame(
            [
                'hasher.hash',
                'transaction.begin',
                'users.findByEmail',
                'users.add',
                'credentials.add',
                'transaction.commit',
            ],
            $this->log->entries(),
        );
        self::assertCount(1, $this->users->all());
        self::assertCount(1, $this->credentials->all());
    }

    public function testCreatesActiveUserWithNormalizedEmail(): void
    {
        $result = $this->registerUser->execute(new RegisterUserRequest('  User@Example.COM ', self::PASSWORD));

        $user = $this->users->all()[0];

        self::assertSame('user@example.com', $user->email()->toString());
        self::assertSame('user@example.com', $result->email->toString());
        self::assertTrue($result->userId->equals($user->id()));
        self::assertSame(UserStatus::Active, $user->status());
        self::assertEquals($this->clock->now(), $user->createdAt());
        self::assertEquals($this->clock->now(), $user->updatedAt());
    }

    public function testStoresOnlyThePasswordHash(): void
    {
        $this->registerUser->execute(new RegisterUserRequest('user@example.com', self::PASSWORD));

        $credential = $this->credentials->all()[0];

        self::assertSame('fake$' . self::PASSWORD, $credential->passwordHash()->toString());
        self::assertTrue($credential->userId()->equals($this->users->all()[0]->id()));
        self::assertNotSame(
            $credential->id()->toString(),
            $this->users->all()[0]->id()->toString(),
        );
    }

    public function testRejectsInvalidEmailBeforeTouchingCollaborators(): void
    {
        $this->expectException(InvalidEmailException::class);

        try {
            $this->registerUser->execute(new RegisterUserRequest('not-an-email', self::PASSWORD));
        } finally {
            self::assertSame([], $this->log->entries());
        }
    }

    public function testRejectsWeakPasswordBeforeTouchingCollaborators(): void
    {
        $this->expectException(InvalidPasswordException::class);

        try {
            $this->registerUser->execute(new RegisterUserRequest('user@example.com', 'short'));
        } finally {
            self::assertSame([], $this->log->entries());
        }
    }

    public function testRejectsEmailThatIsAlreadyRegistered(): void
    {
        $this->registerUser->execute(new RegisterUserRequest('user@example.com', self::PASSWORD));
        $this->log->clear();

        $this->expectException(DuplicateEmailException::class);

        try {
            $this->registerUser->execute(new RegisterUserRequest('USER@example.com', self::PASSWORD));
        } finally {
            self::assertSame(
                ['hasher.hash', 'transaction.begin', 'users.findByEmail', 'transaction.rollback'],
                $this->log->entries(),
            );
            self::assertCount(1, $this->users->all());
            self::assertCount(1, $this->credentials->all());
        }
    }

    public function testPropagatesDuplicateEmailDetectedByTheUniqueConstraint(): void
    {
        $this->users->failNextAddWith(new DuplicateEmailException('The email address is already registered.'));

        $this->expectException(DuplicateEmailException::class);

        try {
            $this->registerUser->execute(new RegisterUserRequest('user@example.com', self::PASSWORD));
        } finally {
            self::assertSame(
                ['hasher.hash', 'transaction.begin', 'users.findByEmail', 'users.add', 'transaction.rollback'],
                $this->log->entries(),
            );
            self::assertCount(0, $this->credentials->all());
        }
    }

    public function testConsumesTheRateLimiterWithTheNormalizedEmail(): void
    {
        $limiter = new RecordingRateLimiter();
        $registerUser = $this->registerUserWith($limiter);

        $registerUser->execute(new RegisterUserRequest(' User@Example.com ', self::PASSWORD));

        self::assertSame(['register:user@example.com'], $limiter->keys());
    }

    public function testStopsWhenTheRateLimitIsExceeded(): void
    {
        $limiter = new RecordingRateLimiter(new TooManyAttemptsException('Too many attempts.'));
        $registerUser = $this->registerUserWith($limiter);

        $this->expectException(TooManyAttemptsException::class);

        try {
            $registerUser->execute(new RegisterUserRequest('user@example.com', self::PASSWORD));
        } finally {
            self::assertSame([], $this->log->entries());
            self::assertCount(0, $this->users->all());
        }
    }

    private function registerUserWith(RecordingRateLimiter $limiter): RegisterUser
    {
        return new RegisterUser(
            $this->users,
            $this->credentials,
            $this->hasher,
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager($this->log),
            $limiter,
        );
    }
}
