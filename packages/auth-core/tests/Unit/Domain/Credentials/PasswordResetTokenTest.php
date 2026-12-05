<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use PhpAuth\Core\Domain\Credentials\InvalidPasswordResetTokenException;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PasswordResetToken::class)]
final class PasswordResetTokenTest extends TestCase
{
    private const string VALID = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testKeepsValue(): void
    {
        self::assertSame(self::VALID, PasswordResetToken::fromString(self::VALID)->toString());
    }

    public function testGeneratesWellFormedTokens(): void
    {
        $first = PasswordResetToken::generate();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}\z/', $first->toString());
        self::assertFalse($first->equals(PasswordResetToken::generate()));
    }

    public function testEquality(): void
    {
        self::assertTrue(PasswordResetToken::fromString(self::VALID)->equals(PasswordResetToken::fromString(self::VALID)));
        self::assertFalse(PasswordResetToken::fromString(self::VALID)->equals(PasswordResetToken::generate()));
    }

    public function testValueIsRedactedWhenDumped(): void
    {
        $token = PasswordResetToken::fromString(self::VALID);

        ob_start();
        var_dump($token);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString(self::VALID, $dump);
        self::assertStringContainsString('[redacted]', $dump);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidPasswordResetTokenException::class);

        PasswordResetToken::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'empty' => [''],
            'too short' => [substr(self::VALID, 0, 42)],
            'too long' => [self::VALID . 'A'],
            'plus sign' => ['+' . substr(self::VALID, 1)],
            'padding' => [substr(self::VALID, 0, 42) . '='],
            'trailing newline' => [self::VALID . "\n"],
        ];
    }
}
