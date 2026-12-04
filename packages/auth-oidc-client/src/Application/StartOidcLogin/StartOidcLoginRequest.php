<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\StartOidcLogin;

final readonly class StartOidcLoginRequest
{
    /**
     * @param string|null $linkUserId local user to link the identity to, instead of authenticating
     */
    public function __construct(
        public string $providerId,
        public ?string $linkUserId = null,
    ) {
    }
}
