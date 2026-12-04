<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\StartOidcLogin;

final readonly class StartOidcLoginResult
{
    public function __construct(
        public string $authorizationUrl,
        public string $stateCookieValue,
    ) {
    }
}
