<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Credential::class)]
final class CredentialTest extends TestCase
{
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string HASH = '$argon2id$v=19$m=65536,t=4,p=1$c2FsdHNhbHQ$aGFzaHZhbHVl';
    private const string NEW_HASH = '$argon2id$v=19$m=65536,t=4,p=1$b3RoZXJzYWx0$bmV3aGFzaA';

    private DateTimeImmutable $createdAt;

    protected function setUp(): void
    {
        $this->createdAt = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    public function testCreateInitializesTimestamps(): void
    {
        $credential = $this->createCredential();

        self::assertTrue($credential->id()->equals(CredentialId::fromString(self::CREDENTIAL_ID)));
        self::assertTrue($credential->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertTrue($credential->passwordHash()->equals(HashedPassword::fromString(self::HASH)));
        self::assertEquals($this->createdAt, $credential->createdAt());
        self::assertEquals($this->createdAt, $credential->updatedAt());
    }

    public function testChangePasswordHashReplacesHashAndUpdatesTimestamp(): void
    {
        $credential = $this->createCredential();
        $changedAt = $this->createdAt->modify('+1 day');

        $credential->changePasswordHash(HashedPassword::fromString(self::NEW_HASH), $changedAt);

        self::assertTrue($credential->passwordHash()->equals(HashedPassword::fromString(self::NEW_HASH)));
        self::assertEquals($changedAt, $credential->updatedAt());
        self::assertEquals($this->createdAt, $credential->createdAt());
    }

    public function testChangePasswordHashRejectsInstantEarlierThanCreation(): void
    {
        $credential = $this->createCredential();

        $this->expectException(InvalidTimestampException::class);

        $credential->changePasswordHash(
            HashedPassword::fromString(self::NEW_HASH),
            $this->createdAt->modify('-1 second'),
        );
    }

    public function testReconstitutePreservesState(): void
    {
        $updatedAt = $this->createdAt->modify('+2 days');

        $credential = Credential::reconstitute(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::NEW_HASH),
            $this->createdAt,
            $updatedAt,
        );

        self::assertTrue($credential->passwordHash()->equals(HashedPassword::fromString(self::NEW_HASH)));
        self::assertEquals($this->createdAt, $credential->createdAt());
        self::assertEquals($updatedAt, $credential->updatedAt());
    }

    public function testReconstituteRejectsUpdatedAtEarlierThanCreatedAt(): void
    {
        $this->expectException(InvalidTimestampException::class);

        Credential::reconstitute(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::HASH),
            $this->createdAt,
            $this->createdAt->modify('-1 second'),
        );
    }

    private function createCredential(): Credential
    {
        return Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::HASH),
            $this->createdAt,
        );
    }
}
