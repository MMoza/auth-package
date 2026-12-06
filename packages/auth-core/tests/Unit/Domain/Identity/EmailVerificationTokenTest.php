<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\InvalidEmailVerificationTokenException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(EmailVerificationToken::class)]
final class EmailVerificationTokenTest extends TestCase
{
    private const string VALID = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testKeepsValue(): void
    {
        self::assertSame(self::VALID, EmailVerificationToken::fromString(self::VALID)->toString());
    }

    public function testGeneratesWellFormedTokens(): void
    {
        $first = EmailVerificationToken::generate();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}\z/', $first->toString());
        self::assertFalse($first->equals(EmailVerificationToken::generate()));
    }

    public function testEquality(): void
    {
        self::assertTrue(
            EmailVerificationToken::fromString(self::VALID)->equals(EmailVerificationToken::fromString(self::VALID)),
        );
        self::assertFalse(EmailVerificationToken::fromString(self::VALID)->equals(EmailVerificationToken::generate()));
    }

    public function testValueIsRedactedWhenDumped(): void
    {
        $token = EmailVerificationToken::fromString(self::VALID);

        ob_start();
        var_dump($token);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString(self::VALID, $dump);
        self::assertStringContainsString('[redacted]', $dump);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidEmailVerificationTokenException::class);

        EmailVerificationToken::fromString($value);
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
