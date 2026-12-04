<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Domain\Session\SessionToken;

/**
 * Builds valid session tokens for tests, in the same format the generator of
 * Sprint 2 will produce.
 */
final class SessionTokenFactory
{
    public static function create(): SessionToken
    {
        return SessionToken::fromString(rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
    }
}
