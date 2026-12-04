<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit\Mapping;

use PhpAuth\Persistence\Pdo\Mapping\MappingException;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UuidCodec::class)]
final class UuidCodecTest extends TestCase
{
    private const string UUID = '0193a5f0-1234-7abc-8def-0123456789ab';

    public function testConvertsToSixteenBytes(): void
    {
        self::assertSame(16, strlen(UuidCodec::toBinary(self::UUID)));
    }

    public function testRoundTrip(): void
    {
        self::assertSame(self::UUID, UuidCodec::fromBinary(UuidCodec::toBinary(self::UUID)));
    }

    public function testRejectsValueThatIsNotACanonicalUuid(): void
    {
        $this->expectException(MappingException::class);

        UuidCodec::toBinary('not-a-uuid');
    }

    public function testRejectsUppercaseUuid(): void
    {
        $this->expectException(MappingException::class);

        UuidCodec::toBinary(strtoupper(self::UUID));
    }

    public function testRejectsBinaryValueOfWrongLength(): void
    {
        $this->expectException(MappingException::class);

        UuidCodec::fromBinary('too short');
    }
}
