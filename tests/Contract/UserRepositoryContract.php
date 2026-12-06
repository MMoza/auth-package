<?php

declare(strict_types=1);

namespace PhpAuth\Tests\Contract;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;

/**
 * Behaviour that every implementation of UserRepositoryInterface must satisfy.
 *
 * The implementations under test are the in-memory doubles of auth-core and
 * the PDO repositories of auth-persistence-pdo.
 */
trait UserRepositoryContract
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string UNKNOWN_USER_ID = '0193a5f0-0000-7000-8000-000000000099';

    /**
     * Returns the repository after emptying its storage.
     */
    abstract protected function userRepositoryOnEmptyStorage(): UserRepositoryInterface;

    public function testFindsAStoredUserByEmail(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $user = self::user();
        $repository->add($user);

        $found = $repository->findByEmail($user->email());

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($user->id()));
        self::assertTrue($found->email()->equals($user->email()));
        self::assertSame($user->status(), $found->status());
        self::assertEquals($user->createdAt(), $found->createdAt());
        self::assertEquals($user->updatedAt(), $found->updatedAt());
    }

    public function testFindsAStoredUserById(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $user = self::user();
        $repository->add($user);

        $found = $repository->findById($user->id());

        self::assertNotNull($found);
        self::assertTrue($found->email()->equals($user->email()));
    }

    public function testKeepsADisabledUser(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $user = self::user();
        $user->disable($user->createdAt()->modify('+1 hour'));
        $repository->add($user);

        $found = $repository->findById($user->id());

        self::assertNotNull($found);
        self::assertSame(UserStatus::Disabled, $found->status());
        self::assertEquals($user->updatedAt(), $found->updatedAt());
    }

    public function testUpdatesTheStatusOfAStoredUser(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $user = self::user();
        $repository->add($user);

        $user->disable($user->createdAt()->modify('+1 hour'));
        $repository->update($user);

        $found = $repository->findById($user->id());

        self::assertNotNull($found);
        self::assertSame(UserStatus::Disabled, $found->status());
        self::assertEquals($user->updatedAt(), $found->updatedAt());
    }

    public function testReturnsNullForAnUnknownEmail(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $repository->add(self::user());

        self::assertNull($repository->findByEmail(Email::fromString('unknown@example.com')));
    }

    public function testReturnsNullForAnUnknownId(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $repository->add(self::user());

        self::assertNull($repository->findById(UserId::fromString(self::UNKNOWN_USER_ID)));
    }

    public function testRejectsAnEmailThatIsAlreadyStored(): void
    {
        $repository = $this->userRepositoryOnEmptyStorage();
        $repository->add(self::user());

        $this->expectException(DuplicateEmailException::class);

        $repository->add(self::user(self::OTHER_USER_ID));
    }

    private static function user(string $id = self::USER_ID, string $email = 'user@example.com'): User
    {
        return User::register(
            UserId::fromString($id),
            Email::fromString($email),
            new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC')),
        );
    }
}
