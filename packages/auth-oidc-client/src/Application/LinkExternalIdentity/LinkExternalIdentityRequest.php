<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\LinkExternalIdentity;

final readonly class LinkExternalIdentityRequest
{
    public function __construct(
        public string $providerId,
        public string $code,
        public string $state,
        public string $stateCookieValue,
        public string $authenticatedUserId,
    ) {
    }
}
