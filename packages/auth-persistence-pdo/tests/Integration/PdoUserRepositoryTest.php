<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoUserRepository::class)]
final class PdoUserRepositoryTest extends DatabaseTestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private PdoUserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PdoUserRepository(self::$pdo);
    }

    public function testStoresAndFindsUserByEmail(): void
    {
        $user = $this->user();

        $this->repository->add($user);

        $found = $this->repository->findByEmail(Email::fromString('user@example.com'));
        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($user->id()));
        self::assertSame('user@example.com', $found->email()->toString());
        self::assertSame(UserStatus::Active, $found->status());
        self::assertEquals($user->createdAt(), $found->createdAt());
        self::assertEquals($user->updatedAt(), $found->updatedAt());
    }

    public function testFindsUserById(): void
    {
        $user = $this->user();
        $this->repository->add($user);

        $found = $this->repository->findById(UserId::fromString(self::USER_ID));

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($user->id()));
    }

    public function testKeepsMicroseconds(): void
    {
        $user = $this->user();
        $this->repository->add($user);

        $found = $this->repository->findById($user->id());

        self::assertNotNull($found);
        self::assertSame('123456', $found->createdAt()->format('u'));
    }

    public function testStoresStatusChanges(): void
    {
        $user = $this->user();
        $user->disable($user->createdAt()->modify('+1 hour'));
        $this->repository->add($user);

        $found = $this->repository->findById($user->id());

        self::assertNotNull($found);
        self::assertSame(UserStatus::Disabled, $found->status());
    }

    public function testReturnsNullForUnknownEmail(): void
    {
        self::assertNull($this->repository->findByEmail(Email::fromString('unknown@example.com')));
    }

    public function testReturnsNullForUnknownId(): void
    {
        self::assertNull($this->repository->findById(UserId::fromString('0193a5f0-0000-7000-8000-000000000099')));
    }

    public function testRejectsDuplicatedEmail(): void
    {
        $this->repository->add($this->user());

        $this->expectException(DuplicateEmailException::class);

        $this->repository->add(User::register(
            UserId::fromString('0193a5f0-0000-7000-8000-000000000002'),
            Email::fromString('user@example.com'),
            new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')),
        ));
    }

    public function testEmailComparisonIsCaseSensitive(): void
    {
        $this->repository->add($this->user());

        $statement = self::$pdo->query("SELECT COUNT(*) FROM users WHERE email = 'USER@EXAMPLE.COM'");
        self::assertNotFalse($statement);
        self::assertSame(0, (int) $statement->fetchColumn());
    }

    private function user(): User
    {
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));

        return User::register(UserId::fromString(self::USER_ID), Email::fromString('user@example.com'), $createdAt);
    }
}
