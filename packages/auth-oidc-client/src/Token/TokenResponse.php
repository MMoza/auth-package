<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Token;

/**
 * Successful response of the token endpoint.
 */
final readonly class TokenResponse
{
    public function __construct(
        public string $accessToken,
        public string $idToken,
        public string $tokenType,
    ) {
    }
}
