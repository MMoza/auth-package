<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\InvalidProviderIdException;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProviderId::class)]
final class ProviderIdTest extends TestCase
{
    public function testKeepsValue(): void
    {
        self::assertSame('keycloak-acme', ProviderId::fromString('keycloak-acme')->toString());
    }

    public function testAcceptsSingleCharacter(): void
    {
        self::assertSame('a', ProviderId::fromString('a')->toString());
    }

    public function testAcceptsMaximumLength(): void
    {
        $value = 'a' . str_repeat('b', 62) . 'c';

        self::assertSame($value, ProviderId::fromString($value)->toString());
    }

    public function testEquality(): void
    {
        self::assertTrue(ProviderId::fromString('google')->equals(ProviderId::fromString('google')));
        self::assertFalse(ProviderId::fromString('google')->equals(ProviderId::fromString('microsoft')));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidProviderIdException::class);

        ProviderId::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'empty' => [''],
            'uppercase' => ['Google'],
            'space' => ['key cloak'],
            'leading hyphen' => ['-google'],
            'trailing underscore' => ['google_'],
            'dot' => ['goog.le'],
            'slash' => ['google/oauth'],
            'too long' => [str_repeat('a', 65)],
            'non ascii' => ['proveedor-ñ'],
        ];
    }
}
