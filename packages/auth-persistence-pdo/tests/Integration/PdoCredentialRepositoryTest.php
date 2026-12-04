<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use PDOException;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\DuplicateCredentialException;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoCredentialRepository::class)]
final class PdoCredentialRepositoryTest extends DatabaseTestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string HASH = '$argon2id$v=19$m=65536,t=4,p=1$c2FsdHNhbHQ$aGFzaHZhbHVl';
    private const string NEW_HASH = '$argon2id$v=19$m=65536,t=4,p=1$b3RoZXJzYWx0$bmV3aGFzaA';

    private PdoCredentialRepository $repository;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PdoCredentialRepository(self::$pdo);
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
        $this->seedUser();
    }

    public function testStoresAndFindsCredentialByUser(): void
    {
        $credential = $this->credential();
        $this->repository->add($credential);

        $found = $this->repository->findByUserId(UserId::fromString(self::USER_ID));

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($credential->id()));
        self::assertTrue($found->userId()->equals($credential->userId()));
        self::assertTrue($found->passwordHash()->equals($credential->passwordHash()));
        self::assertEquals($credential->createdAt(), $found->createdAt());
        self::assertEquals($credential->updatedAt(), $found->updatedAt());
    }

    public function testUpdatesPasswordHash(): void
    {
        $credential = $this->credential();
        $this->repository->add($credential);

        $changedAt = $this->now->modify('+1 day');
        $credential->changePasswordHash(HashedPassword::fromString(self::NEW_HASH), $changedAt);
        $this->repository->update($credential);

        $found = $this->repository->findByUserId($credential->userId());

        self::assertNotNull($found);
        self::assertSame(self::NEW_HASH, $found->passwordHash()->toString());
        self::assertEquals($changedAt, $found->updatedAt());
    }

    public function testReturnsNullForUserWithoutCredential(): void
    {
        self::assertNull($this->repository->findByUserId(UserId::fromString(self::USER_ID)));
    }

    public function testRejectsSecondCredentialForTheSameUser(): void
    {
        $this->repository->add($this->credential());

        $this->expectException(DuplicateCredentialException::class);

        $this->repository->add(Credential::create(
            CredentialId::fromString('0193a5f0-0000-7000-8000-000000000003'),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::NEW_HASH),
            $this->now,
        ));
    }

    public function testRejectsCredentialOfUnknownUser(): void
    {
        $this->expectException(PDOException::class);

        $this->repository->add(Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString('0193a5f0-0000-7000-8000-000000000099'),
            HashedPassword::fromString(self::HASH),
            $this->now,
        ));
    }

    private function seedUser(): void
    {
        (new PdoUserRepository(self::$pdo))->add(User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->now,
        ));
    }

    private function credential(): Credential
    {
        return Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::HASH),
            $this->now,
        );
    }
}
