<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Http;

/**
 * Security headers sent with every response.
 */
final class SecurityHeaders
{
    /**
     * @return list<string>
     */
    public static function for(bool $secure): array
    {
        $headers = [
            "Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
            'X-Content-Type-Options: nosniff',
            'X-Frame-Options: DENY',
            'Referrer-Policy: same-origin',
        ];

        if ($secure) {
            $headers[] = 'Strict-Transport-Security: max-age=31536000';
        }

        return $headers;
    }
}
