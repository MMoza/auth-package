<?php

declare(strict_types=1);

namespace PhpAuth\Core\Security;

use PhpAuth\Core\Contracts\Security\SessionTokenGeneratorInterface;
use PhpAuth\Core\Domain\Session\SessionToken;

/**
 * Generates session tokens from 32 cryptographically secure random bytes,
 * encoded as base64url without padding (43 characters, 256 bits of entropy).
 */
final class RandomSessionTokenGenerator implements SessionTokenGeneratorInterface
{
    private const int BYTES = 32;

    public function generate(): SessionToken
    {
        $encoded = rtrim(strtr(base64_encode(random_bytes(self::BYTES)), '+/', '-_'), '=');

        return SessionToken::fromString($encoded);
    }
}
