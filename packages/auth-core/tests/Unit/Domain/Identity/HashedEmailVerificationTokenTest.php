<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\InvalidEmailVerificationTokenException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HashedEmailVerificationToken::class)]
final class HashedEmailVerificationTokenTest extends TestCase
{
    private const string TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';

    public function testComputesTheSha256Digest(): void
    {
        $hash = HashedEmailVerificationToken::fromToken(EmailVerificationToken::fromString(self::TOKEN));

        self::assertSame(hash('sha256', self::TOKEN), $hash->toString());
    }

    public function testEquality(): void
    {
        $hash = HashedEmailVerificationToken::fromToken(EmailVerificationToken::fromString(self::TOKEN));

        self::assertTrue($hash->equals(
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::fromString(self::TOKEN)),
        ));
        self::assertFalse($hash->equals(
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::generate()),
        ));
    }

    public function testRejectsInvalidValues(): void
    {
        $this->expectException(InvalidEmailVerificationTokenException::class);

        HashedEmailVerificationToken::fromString(strtoupper(hash('sha256', self::TOKEN)));
    }
}
