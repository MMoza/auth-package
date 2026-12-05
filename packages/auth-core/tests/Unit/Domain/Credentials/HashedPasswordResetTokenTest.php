<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordResetTokenException;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HashedPasswordResetToken::class)]
final class HashedPasswordResetTokenTest extends TestCase
{
    private const string TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testComputesTheSha256Digest(): void
    {
        $hash = HashedPasswordResetToken::fromToken(PasswordResetToken::fromString(self::TOKEN));

        self::assertSame(hash('sha256', self::TOKEN), $hash->toString());
    }

    public function testEquality(): void
    {
        $hash = HashedPasswordResetToken::fromToken(PasswordResetToken::fromString(self::TOKEN));

        self::assertTrue($hash->equals(HashedPasswordResetToken::fromToken(PasswordResetToken::fromString(self::TOKEN))));
        self::assertFalse($hash->equals(HashedPasswordResetToken::fromToken(PasswordResetToken::generate())));
    }

    public function testRejectsInvalidValues(): void
    {
        $this->expectException(InvalidPasswordResetTokenException::class);

        HashedPasswordResetToken::fromString(strtoupper(hash('sha256', self::TOKEN)));
    }
}
