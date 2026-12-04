<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidUuidV7Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserId::class)]
final class UserIdTest extends TestCase
{
    private const string VALID = '0193a5f0-0000-7000-8000-000000000001';

    public function testKeepsCanonicalValue(): void
    {
        self::assertSame(self::VALID, UserId::fromString(self::VALID)->toString());
    }

    public function testEquality(): void
    {
        self::assertTrue(UserId::fromString(self::VALID)->equals(UserId::fromString(self::VALID)));
        self::assertFalse(UserId::fromString(self::VALID)->equals(UserId::fromString('0193a5f0-0000-7000-8000-000000000002')));
    }

    public function testRejectsValueThatIsNotUuidV7(): void
    {
        $this->expectException(InvalidUuidV7Exception::class);

        UserId::fromString('0193a5f0-0000-4000-8000-000000000001');
    }
}
