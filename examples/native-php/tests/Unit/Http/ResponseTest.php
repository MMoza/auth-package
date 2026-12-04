<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Tests\Unit\Http;

use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Response::class)]
final class ResponseTest extends TestCase
{
    public function testHtmlResponse(): void
    {
        $response = Response::html('<p>Hola</p>');

        self::assertSame(200, $response->status);
        self::assertSame('<p>Hola</p>', $response->body);
        self::assertSame(['Content-Type: text/html; charset=utf-8'], $response->headers);
        self::assertSame([], $response->cookies);
    }

    public function testRedirectUsesSeeOther(): void
    {
        $response = Response::redirect('/login');

        self::assertSame(303, $response->status);
        self::assertSame('', $response->body);
        self::assertSame(['Location: /login'], $response->headers);
    }

    public function testKeepsEveryCookieAndHeader(): void
    {
        $session = Cookie::session('php_auth_session', 'token', true);
        $csrf = Cookie::session('php_auth_csrf', 'csrf-token', true);

        $response = Response::redirect('/profile')
            ->withCookie($session)
            ->withCookie($csrf)
            ->withHeaders(['X-Frame-Options: DENY']);

        self::assertSame([$session, $csrf], $response->cookies);
        self::assertSame(['Location: /profile', 'X-Frame-Options: DENY'], $response->headers);
    }
}
