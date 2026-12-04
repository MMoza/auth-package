<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\InvalidExternalSubjectException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExternalSubject::class)]
final class ExternalSubjectTest extends TestCase
{
    public function testKeepsValue(): void
    {
        self::assertSame('1092837465', ExternalSubject::fromString('1092837465')->toString());
    }

    public function testAcceptsMaximumLength(): void
    {
        $value = str_repeat('a', ExternalSubject::MAX_LENGTH);

        self::assertSame($value, ExternalSubject::fromString($value)->toString());
    }

    public function testEqualityIsCaseSensitive(): void
    {
        self::assertTrue(ExternalSubject::fromString('AbC')->equals(ExternalSubject::fromString('AbC')));
        self::assertFalse(ExternalSubject::fromString('AbC')->equals(ExternalSubject::fromString('abc')));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidExternalSubjectException::class);

        ExternalSubject::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'empty' => [''],
            'too long' => [str_repeat('a', ExternalSubject::MAX_LENGTH + 1)],
            'newline' => ["subject\n"],
            'null byte' => ["subject\0"],
        ];
    }
}
