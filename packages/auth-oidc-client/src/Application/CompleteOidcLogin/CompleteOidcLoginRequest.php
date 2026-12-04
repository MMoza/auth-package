<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\CompleteOidcLogin;

final readonly class CompleteOidcLoginRequest
{
    public function __construct(
        public string $providerId,
        public string $code,
        public string $state,
        public string $stateCookieValue,
    ) {
    }
}
