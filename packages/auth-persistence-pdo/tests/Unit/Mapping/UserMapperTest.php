<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit\Mapping;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Persistence\Pdo\Mapping\MappingException;
use PhpAuth\Persistence\Pdo\Mapping\UserMapper;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserMapper::class)]
final class UserMapperTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    public function testMapsUserToRow(): void
    {
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
        $user = User::reconstitute(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            UserStatus::Disabled,
            $createdAt,
            $createdAt->modify('+1 hour'),
        );

        self::assertSame(
            [
                'id' => UuidCodec::toBinary(self::USER_ID),
                'email' => 'user@example.com',
                'status' => 'disabled',
                'created_at' => '2026-12-04 10:00:00.123456',
                'updated_at' => '2026-12-04 11:00:00.123456',
            ],
            UserMapper::toRow($user),
        );
    }

    public function testRoundTrip(): void
    {
        $createdAt = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
        $user = User::reconstitute(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            UserStatus::Active,
            $createdAt,
            $createdAt,
        );

        $mapped = UserMapper::toDomain(UserMapper::toRow($user));

        self::assertTrue($mapped->id()->equals($user->id()));
        self::assertTrue($mapped->email()->equals($user->email()));
        self::assertSame($user->status(), $mapped->status());
        self::assertEquals($user->createdAt(), $mapped->createdAt());
        self::assertEquals($user->updatedAt(), $mapped->updatedAt());
    }

    public function testRejectsRowWithUnknownStatus(): void
    {
        $this->expectException(MappingException::class);

        UserMapper::toDomain([
            'id' => UuidCodec::toBinary(self::USER_ID),
            'email' => 'user@example.com',
            'status' => 'unknown',
            'created_at' => '2026-12-04 10:00:00.000000',
            'updated_at' => '2026-12-04 10:00:00.000000',
        ]);
    }
}
