<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Tests\Unit\Security;

use PhpAuth\Example\NativePhp\Security\CsrfToken;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CsrfToken::class)]
final class CsrfTokenTest extends TestCase
{
    private CsrfToken $csrf;

    protected function setUp(): void
    {
        $this->csrf = new CsrfToken();
    }

    public function testGeneratesWellFormedToken(): void
    {
        $token = $this->csrf->generate();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}\z/', $token);
        self::assertNotSame($token, $this->csrf->generate());
    }

    public function testCurrentReturnsWellFormedCookieValue(): void
    {
        $token = $this->csrf->generate();

        self::assertSame($token, $this->csrf->current($token));
    }

    public function testCurrentRejectsMissingOrMalformedValue(): void
    {
        self::assertNull($this->csrf->current(null));
        self::assertNull($this->csrf->current(''));
        self::assertNull($this->csrf->current('not-a-token'));
        self::assertNull($this->csrf->current($this->csrf->generate() . "\n"));
    }

    public function testMatchesEqualValues(): void
    {
        $token = $this->csrf->generate();

        self::assertTrue($this->csrf->matches($token, $token));
    }

    public function testRejectsDifferentOrMissingValues(): void
    {
        $token = $this->csrf->generate();

        self::assertFalse($this->csrf->matches($token, $this->csrf->generate()));
        self::assertFalse($this->csrf->matches(null, $token));
        self::assertFalse($this->csrf->matches($token, null));
        self::assertFalse($this->csrf->matches($token, ''));
        self::assertFalse($this->csrf->matches($token, 'not-a-token'));
    }
}
