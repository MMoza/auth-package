<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\StartOidcLogin;

use PhpAuth\Oidc\Security\FlowPurpose;

final readonly class StartOidcLoginRequest
{
    /**
     * @param string|null $accountUserId local account the flow is bound to, required unless the purpose is authentication
     */
    public function __construct(
        public string $providerId,
        public FlowPurpose $purpose = FlowPurpose::Authenticate,
        public ?string $accountUserId = null,
    ) {
    }
}
