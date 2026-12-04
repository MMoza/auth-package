<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Shared;

use PhpAuth\Core\Domain\Shared\InvalidUuidV7Exception;
use PhpAuth\Core\Domain\Shared\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(UuidV7::class)]
final class UuidV7Test extends TestCase
{
    private const string VALID = '0193a5f0-1234-7abc-8def-0123456789ab';

    public function testAcceptsCanonicalValue(): void
    {
        self::assertSame(self::VALID, UuidV7::fromString(self::VALID)->toString());
    }

    public function testNormalizesUppercase(): void
    {
        self::assertSame(self::VALID, UuidV7::fromString(strtoupper(self::VALID))->toString());
    }

    public function testEquality(): void
    {
        self::assertTrue(UuidV7::fromString(self::VALID)->equals(UuidV7::fromString(self::VALID)));
        self::assertFalse(UuidV7::fromString(self::VALID)->equals(UuidV7::fromString('0193a5f0-1234-7abc-8def-0123456789ac')));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidUuidV7Exception::class);

        UuidV7::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'empty' => [''],
            'not a uuid' => ['not-a-uuid'],
            'version 4' => ['0193a5f0-1234-4abc-8def-0123456789ab'],
            'variant c' => ['0193a5f0-1234-7abc-cdef-0123456789ab'],
            'variant 0' => ['0193a5f0-1234-7abc-0def-0123456789ab'],
            'short group' => ['0193a5f0-123-7abc-8def-0123456789ab'],
            'long last group' => ['0193a5f0-1234-7abc-8def-0123456789abc'],
            'non hexadecimal' => ['0193a5f0-1234-7abc-8def-0123456789zz'],
            'leading space' => [' ' . self::VALID],
            'trailing newline' => [self::VALID . "\n"],
        ];
    }
}
