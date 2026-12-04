<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Email::class)]
final class EmailTest extends TestCase
{
    public function testNormalizesSurroundingWhitespaceAndCase(): void
    {
        $email = Email::fromString("  User.Name+Tag@Example.COM \t");

        self::assertSame('user.name+tag@example.com', $email->toString());
    }

    public function testStringCastReturnsNormalizedValue(): void
    {
        self::assertSame('user@example.com', (string) Email::fromString('USER@example.com'));
    }

    public function testEqualityUsesNormalizedValue(): void
    {
        self::assertTrue(Email::fromString('User@Example.com')->equals(Email::fromString(' user@example.com ')));
        self::assertFalse(Email::fromString('user@example.com')->equals(Email::fromString('other@example.com')));
    }

    public function testAcceptsMaximumLength(): void
    {
        $email = Email::fromString(self::addressOfLength(Email::MAX_LENGTH));

        self::assertSame(Email::MAX_LENGTH, strlen($email->toString()));
    }

    #[DataProvider('invalidAddresses')]
    public function testRejectsInvalidAddresses(string $value): void
    {
        $this->expectException(InvalidEmailException::class);

        Email::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAddresses(): array
    {
        return [
            'empty' => [''],
            'only whitespace' => ['   '],
            'missing at sign' => ['user.example.com'],
            'missing domain' => ['user@'],
            'missing local part' => ['@example.com'],
            'inner space' => ['user name@example.com'],
            'local part longer than 64 characters' => [str_repeat('a', 65) . '@example.com'],
            'longer than 254 characters' => [self::addressOfLength(Email::MAX_LENGTH + 1)],
            'non ascii domain' => ['user@ejemplo.españa'],
            'non ascii local part' => ['úsuario@example.com'],
        ];
    }

    /**
     * Builds an address of the given total length that is valid for
     * filter_var(): a 64 character local part and a multi-label domain.
     */
    private static function addressOfLength(int $length): string
    {
        $localPart = str_repeat('a', 64);
        $domainLength = $length - strlen($localPart) - 1;
        $labels = str_repeat('a.', intdiv($domainLength - 2, 2));

        return $localPart . '@' . $labels . str_repeat('a', $domainLength - strlen($labels));
    }
}
