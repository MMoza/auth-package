<?php

declare(strict_types=1);

namespace PhpAuth\Tests\Contract;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\DuplicateCredentialException;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Behaviour that every implementation of CredentialRepositoryInterface must
 * satisfy.
 */
trait CredentialRepositoryContract
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string OTHER_CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000003';
    private const string HASH = '$argon2id$v=19$m=65536,t=4,p=1$c2FsdHNhbHQ$aGFzaHZhbHVl';
    private const string NEW_HASH = '$argon2id$v=19$m=65536,t=4,p=1$b3RoZXJzYWx0$bmV3aGFzaA';

    /**
     * Returns the repository after emptying its storage.
     */
    abstract protected function credentialRepositoryOnEmptyStorage(): CredentialRepositoryInterface;

    /**
     * Stores a user, which the credential repository needs to exist.
     */
    abstract protected function persistUser(User $user): void;

    public function testFindsTheCredentialOfAUser(): void
    {
        $repository = $this->credentialRepositoryOnEmptyStorage();
        $this->persistUser(self::user());
        $credential = self::credential();
        $repository->add($credential);

        $found = $repository->findByUserId($credential->userId());

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($credential->id()));
        self::assertTrue($found->userId()->equals($credential->userId()));
        self::assertTrue($found->passwordHash()->equals($credential->passwordHash()));
        self::assertEquals($credential->createdAt(), $found->createdAt());
        self::assertEquals($credential->updatedAt(), $found->updatedAt());
    }

    public function testReturnsNullForAUserWithoutCredential(): void
    {
        $repository = $this->credentialRepositoryOnEmptyStorage();
        $this->persistUser(self::user());

        self::assertNull($repository->findByUserId(UserId::fromString(self::USER_ID)));
    }

    public function testUpdatePersistsTheNewHashAndTimestamp(): void
    {
        $repository = $this->credentialRepositoryOnEmptyStorage();
        $this->persistUser(self::user());
        $credential = self::credential();
        $repository->add($credential);

        $changedAt = $credential->createdAt()->modify('+1 day');
        $credential->changePasswordHash(HashedPassword::fromString(self::NEW_HASH), $changedAt);
        $repository->update($credential);

        $found = $repository->findByUserId($credential->userId());

        self::assertNotNull($found);
        self::assertSame(self::NEW_HASH, $found->passwordHash()->toString());
        self::assertEquals($changedAt, $found->updatedAt());
        self::assertEquals($credential->createdAt(), $found->createdAt());
    }

    public function testRejectsASecondCredentialForTheSameUser(): void
    {
        $repository = $this->credentialRepositoryOnEmptyStorage();
        $this->persistUser(self::user());
        $repository->add(self::credential());

        $this->expectException(DuplicateCredentialException::class);

        $repository->add(Credential::create(
            CredentialId::fromString(self::OTHER_CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::NEW_HASH),
            self::now(),
        ));
    }

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
    }

    private static function user(): User
    {
        return User::register(UserId::fromString(self::USER_ID), Email::fromString('user@example.com'), self::now());
    }

    private static function credential(): Credential
    {
        return Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::HASH),
            self::now(),
        );
    }
}
