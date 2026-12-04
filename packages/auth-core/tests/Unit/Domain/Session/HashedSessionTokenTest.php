<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Session;

use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\InvalidSessionTokenException;
use PhpAuth\Core\Domain\Session\SessionToken;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(HashedSessionToken::class)]
final class HashedSessionTokenTest extends TestCase
{
    private const string TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testFromTokenComputesSha256Digest(): void
    {
        $hash = HashedSessionToken::fromToken(SessionToken::fromString(self::TOKEN));

        self::assertSame(hash('sha256', self::TOKEN), $hash->toString());
    }

    public function testDifferentTokensProduceDifferentHashes(): void
    {
        $first = HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate());
        $second = HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate());

        self::assertFalse($first->equals($second));
    }

    public function testEquality(): void
    {
        $hash = HashedSessionToken::fromToken(SessionToken::fromString(self::TOKEN));

        self::assertTrue($hash->equals(HashedSessionToken::fromToken(SessionToken::fromString(self::TOKEN))));
    }

    public function testValueIsRedactedWhenDumped(): void
    {
        $hash = HashedSessionToken::fromToken(SessionToken::fromString(self::TOKEN));

        ob_start();
        var_dump($hash);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString($hash->toString(), $dump);
        self::assertStringContainsString('[redacted]', $dump);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidSessionTokenException::class);

        HashedSessionToken::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        $valid = hash('sha256', self::TOKEN);

        return [
            'empty' => [''],
            'too short' => [substr($valid, 0, 63)],
            'too long' => [$valid . '0'],
            'uppercase' => [strtoupper($valid)],
            'non hexadecimal' => ['z' . substr($valid, 1)],
            'trailing newline' => [$valid . "\n"],
        ];
    }
}
