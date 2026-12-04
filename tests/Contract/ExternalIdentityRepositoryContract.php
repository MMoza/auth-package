<?php

declare(strict_types=1);

namespace PhpAuth\Tests\Contract;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Behaviour that every implementation of ExternalIdentityRepositoryInterface
 * must satisfy.
 */
trait ExternalIdentityRepositoryContract
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';

    /**
     * Returns the repository after emptying its storage.
     */
    abstract protected function externalIdentityRepositoryOnEmptyStorage(): ExternalIdentityRepositoryInterface;

    /**
     * Stores a user, which the identity repository needs to exist.
     */
    abstract protected function persistUser(User $user): void;

    public function testFindsAStoredIdentity(): void
    {
        $repository = $this->externalIdentityRepositoryOnEmptyStorage();
        $this->persistUsers();
        $identity = self::identity(self::USER_ID, 'google', '1092837465');
        $repository->add($identity);

        $found = $repository->findByProviderAndSubject($identity->providerId(), $identity->subject());

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals($identity->userId()));
        self::assertTrue($found->providerId()->equals($identity->providerId()));
        self::assertTrue($found->subject()->equals($identity->subject()));
        self::assertEquals($identity->createdAt(), $found->createdAt());
    }

    public function testReturnsNullForAnUnknownIdentity(): void
    {
        $repository = $this->externalIdentityRepositoryOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::identity(self::USER_ID, 'google', '1092837465'));

        $unknown = $repository->findByProviderAndSubject(
            ProviderId::fromString('google'),
            ExternalSubject::fromString('unknown-subject'),
        );

        self::assertNull($unknown);
    }

    public function testListsOnlyTheIdentitiesOfTheUser(): void
    {
        $repository = $this->externalIdentityRepositoryOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::identity(self::USER_ID, 'google', '1092837465'));
        $repository->add(self::identity(self::USER_ID, 'microsoft', 'another-subject'));
        $repository->add(self::identity(self::OTHER_USER_ID, 'google', 'other-subject'));

        $found = $repository->findByUserId(UserId::fromString(self::USER_ID));

        self::assertCount(2, $found);
        self::assertSame(['google', 'microsoft'], array_map(
            static fn (ExternalIdentity $identity): string => $identity->providerId()->toString(),
            $found,
        ));
    }

    public function testRejectsAnIdentityThatIsAlreadyLinked(): void
    {
        $repository = $this->externalIdentityRepositoryOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::identity(self::USER_ID, 'google', '1092837465'));

        $this->expectException(DuplicateExternalIdentityException::class);

        $repository->add(self::identity(self::OTHER_USER_ID, 'google', '1092837465'));
    }

    public function testAllowsTheSameSubjectInAnotherProvider(): void
    {
        $repository = $this->externalIdentityRepositoryOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::identity(self::USER_ID, 'google', '1092837465'));
        $repository->add(self::identity(self::OTHER_USER_ID, 'microsoft', '1092837465'));

        $found = $repository->findByProviderAndSubject(
            ProviderId::fromString('microsoft'),
            ExternalSubject::fromString('1092837465'),
        );

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals(UserId::fromString(self::OTHER_USER_ID)));
    }

    public function testRemoveDeletesTheIdentity(): void
    {
        $repository = $this->externalIdentityRepositoryOnEmptyStorage();
        $this->persistUsers();
        $identity = self::identity(self::USER_ID, 'google', '1092837465');
        $repository->add($identity);

        $repository->remove($identity);

        self::assertNull($repository->findByProviderAndSubject($identity->providerId(), $identity->subject()));
        self::assertSame([], $repository->findByUserId(UserId::fromString(self::USER_ID)));
    }

    private function persistUsers(): void
    {
        $this->persistUser(self::user(self::USER_ID, 'user@example.com'));
        $this->persistUser(self::user(self::OTHER_USER_ID, 'other@example.com'));
    }

    private static function user(string $id, string $email): User
    {
        return User::register(UserId::fromString($id), Email::fromString($email), self::now());
    }

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
    }

    private static function identity(string $userId, string $providerId, string $subject): ExternalIdentity
    {
        return ExternalIdentity::link(
            UserId::fromString($userId),
            ProviderId::fromString($providerId),
            ExternalSubject::fromString($subject),
            self::now(),
        );
    }
}
