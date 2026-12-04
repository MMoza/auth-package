<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Tests\Unit\Http;

use PhpAuth\Example\NativePhp\Http\Cookie;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Cookie::class)]
final class CookieTest extends TestCase
{
    public function testSessionCookieOverHttp(): void
    {
        $line = Cookie::session('php_auth_session', 'token-value', false)->toHeaderLine();

        self::assertSame('php_auth_session=token-value; Path=/; HttpOnly; SameSite=Lax', $line);
    }

    public function testSessionCookieOverHttps(): void
    {
        $line = Cookie::session('php_auth_session', 'token-value', true)->toHeaderLine();

        self::assertStringContainsString('Secure', $line);
        self::assertStringContainsString('HttpOnly', $line);
        self::assertStringContainsString('SameSite=Lax', $line);
        self::assertStringNotContainsString('Max-Age', $line);
        self::assertStringNotContainsString('Domain=', $line);
    }

    public function testDeletionCookie(): void
    {
        $line = Cookie::deletion('php_auth_session', true)->toHeaderLine();

        self::assertStringStartsWith('php_auth_session=;', $line);
        self::assertStringContainsString('Max-Age=0', $line);
        self::assertStringContainsString('HttpOnly', $line);
    }
}
