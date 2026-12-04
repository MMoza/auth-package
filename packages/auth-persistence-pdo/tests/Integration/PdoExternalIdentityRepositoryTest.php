<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use PDOException;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\PdoExternalIdentityRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoExternalIdentityRepository::class)]
final class PdoExternalIdentityRepositoryTest extends DatabaseTestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';

    private PdoExternalIdentityRepository $repository;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PdoExternalIdentityRepository(self::$pdo);
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
        $this->seedUser(self::USER_ID, 'user@example.com');
        $this->seedUser(self::OTHER_USER_ID, 'other@example.com');
    }

    public function testStoresAndFindsIdentity(): void
    {
        $identity = $this->identity(self::USER_ID, 'google', '1092837465');
        $this->repository->add($identity);

        $found = $this->repository->findByProviderAndSubject(
            ProviderId::fromString('google'),
            ExternalSubject::fromString('1092837465'),
        );

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals($identity->userId()));
        self::assertTrue($found->providerId()->equals($identity->providerId()));
        self::assertTrue($found->subject()->equals($identity->subject()));
        self::assertEquals($identity->createdAt(), $found->createdAt());
    }

    public function testReturnsNullForUnknownIdentity(): void
    {
        self::assertNull($this->repository->findByProviderAndSubject(
            ProviderId::fromString('google'),
            ExternalSubject::fromString('unknown'),
        ));
    }

    public function testSubjectComparisonIsCaseSensitive(): void
    {
        $this->repository->add($this->identity(self::USER_ID, 'google', 'AbC'));

        self::assertNull($this->repository->findByProviderAndSubject(
            ProviderId::fromString('google'),
            ExternalSubject::fromString('abc'),
        ));
    }

    public function testSameSubjectInAnotherProviderIsAllowed(): void
    {
        $this->repository->add($this->identity(self::USER_ID, 'google', '1092837465'));
        $this->repository->add($this->identity(self::OTHER_USER_ID, 'microsoft', '1092837465'));

        $found = $this->repository->findByProviderAndSubject(
            ProviderId::fromString('microsoft'),
            ExternalSubject::fromString('1092837465'),
        );

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals(UserId::fromString(self::OTHER_USER_ID)));
    }

    public function testRejectsIdentityAlreadyLinked(): void
    {
        $this->repository->add($this->identity(self::USER_ID, 'google', '1092837465'));

        $this->expectException(DuplicateExternalIdentityException::class);

        $this->repository->add($this->identity(self::OTHER_USER_ID, 'google', '1092837465'));
    }

    public function testRejectsIdentityOfUnknownUser(): void
    {
        $this->expectException(PDOException::class);

        $this->repository->add($this->identity('0193a5f0-0000-7000-8000-000000000099', 'google', '1092837465'));
    }

    public function testFindsEveryIdentityOfAUser(): void
    {
        $this->repository->add($this->identity(self::USER_ID, 'google', '1092837465'));
        $this->repository->add($this->identity(self::USER_ID, 'microsoft', 'another-subject'));
        $this->repository->add($this->identity(self::OTHER_USER_ID, 'google', 'other-subject'));

        $found = $this->repository->findByUserId(UserId::fromString(self::USER_ID));

        self::assertCount(2, $found);
        self::assertSame(['google', 'microsoft'], array_map(
            static fn (ExternalIdentity $identity): string => $identity->providerId()->toString(),
            $found,
        ));
    }

    public function testRemovesAnIdentity(): void
    {
        $identity = $this->identity(self::USER_ID, 'google', '1092837465');
        $this->repository->add($identity);

        $this->repository->remove($identity);

        self::assertNull($this->repository->findByProviderAndSubject(
            ProviderId::fromString('google'),
            ExternalSubject::fromString('1092837465'),
        ));
        self::assertSame([], $this->repository->findByUserId(UserId::fromString(self::USER_ID)));
    }

    public function testRemovingAnUnknownIdentityChangesNothing(): void
    {
        $this->repository->add($this->identity(self::USER_ID, 'google', '1092837465'));

        $this->repository->remove($this->identity(self::USER_ID, 'google', 'unknown-subject'));

        self::assertCount(1, $this->repository->findByUserId(UserId::fromString(self::USER_ID)));
    }

    private function seedUser(string $id, string $email): void
    {
        (new PdoUserRepository(self::$pdo))->add(User::register(
            UserId::fromString($id),
            Email::fromString($email),
            $this->now,
        ));
    }

    private function identity(string $userId, string $providerId, string $subject): ExternalIdentity
    {
        return ExternalIdentity::link(
            UserId::fromString($userId),
            ProviderId::fromString($providerId),
            ExternalSubject::fromString($subject),
            $this->now,
        );
    }
}
