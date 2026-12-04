<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit\Mapping;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\Mapping\CredentialMapper;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CredentialMapper::class)]
final class CredentialMapperTest extends TestCase
{
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string HASH = '$argon2id$v=19$m=65536,t=4,p=1$c2FsdHNhbHQ$aGFzaHZhbHVl';

    public function testMapsCredentialToRow(): void
    {
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.000000', new DateTimeZone('UTC'));

        $row = CredentialMapper::toRow($this->credential($createdAt));

        self::assertSame(
            [
                'id' => UuidCodec::toBinary(self::CREDENTIAL_ID),
                'user_id' => UuidCodec::toBinary(self::USER_ID),
                'password_hash' => self::HASH,
                'created_at' => '2026-12-04 10:00:00.000000',
                'updated_at' => '2026-12-04 10:00:00.000000',
            ],
            $row,
        );
    }

    public function testRoundTrip(): void
    {
        $credential = $this->credential(new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC')));

        $mapped = CredentialMapper::toDomain(CredentialMapper::toRow($credential));

        self::assertTrue($mapped->id()->equals($credential->id()));
        self::assertTrue($mapped->userId()->equals($credential->userId()));
        self::assertTrue($mapped->passwordHash()->equals($credential->passwordHash()));
        self::assertEquals($credential->createdAt(), $mapped->createdAt());
        self::assertEquals($credential->updatedAt(), $mapped->updatedAt());
    }

    private function credential(DateTimeImmutable $createdAt): Credential
    {
        return Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString(self::HASH),
            $createdAt,
        );
    }
}
