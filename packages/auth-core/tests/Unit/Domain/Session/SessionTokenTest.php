<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Session;

use PhpAuth\Core\Domain\Session\InvalidSessionTokenException;
use PhpAuth\Core\Domain\Session\SessionToken;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionToken::class)]
final class SessionTokenTest extends TestCase
{
    private const string VALID = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testKeepsValue(): void
    {
        self::assertSame(self::VALID, SessionToken::fromString(self::VALID)->toString());
    }

    public function testAcceptsGeneratedToken(): void
    {
        $token = (new RandomSessionTokenGenerator())->generate();

        self::assertSame(43, strlen($token->toString()));
    }

    public function testEquality(): void
    {
        self::assertTrue(SessionToken::fromString(self::VALID)->equals(SessionToken::fromString(self::VALID)));
        self::assertFalse(SessionToken::fromString(self::VALID)->equals((new RandomSessionTokenGenerator())->generate()));
    }

    public function testValueIsRedactedWhenDumped(): void
    {
        $token = SessionToken::fromString(self::VALID);

        ob_start();
        var_dump($token);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString(self::VALID, $dump);
        self::assertStringContainsString('[redacted]', $dump);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidSessionTokenException::class);

        SessionToken::fromString($value);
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
            'slash' => ['/' . substr(self::VALID, 1)],
            'padding' => [substr(self::VALID, 0, 42) . '='],
            'space' => [' ' . substr(self::VALID, 1)],
            'trailing newline' => [self::VALID . "\n"],
        ];
    }
}
