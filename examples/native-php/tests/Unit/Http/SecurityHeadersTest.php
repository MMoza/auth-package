<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Tests\Unit\Http;

use PhpAuth\Example\NativePhp\Http\SecurityHeaders;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SecurityHeaders::class)]
final class SecurityHeadersTest extends TestCase
{
    public function testHeadersOverHttp(): void
    {
        $headers = SecurityHeaders::for(false);

        self::assertContains('X-Content-Type-Options: nosniff', $headers);
        self::assertContains('X-Frame-Options: DENY', $headers);
        self::assertContains('Referrer-Policy: same-origin', $headers);
        self::assertContains(
            "Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
            $headers,
        );
        self::assertNotContains('Strict-Transport-Security: max-age=31536000', $headers);
    }

    public function testAddsHstsOverHttps(): void
    {
        self::assertContains('Strict-Transport-Security: max-age=31536000', SecurityHeaders::for(true));
    }
}
