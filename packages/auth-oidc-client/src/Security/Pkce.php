<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Security;

/**
 * Proof Key for Code Exchange, with the S256 challenge method.
 */
final class Pkce
{
    private const int VERIFIER_BYTES = 32;

    public static function generateVerifier(): string
    {
        return self::encode(random_bytes(self::VERIFIER_BYTES));
    }

    public static function challenge(string $verifier): string
    {
        return self::encode(hash('sha256', $verifier, true));
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
