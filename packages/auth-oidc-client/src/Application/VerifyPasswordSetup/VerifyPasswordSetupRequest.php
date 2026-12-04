<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\VerifyPasswordSetup;

final readonly class VerifyPasswordSetupRequest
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
