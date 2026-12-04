<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\BeginExternalIdentityLink;

final readonly class BeginExternalIdentityLinkRequest
{
    public function __construct(
        public string $userId,
        public string $providerId,
        public string $currentPassword,
    ) {
    }
}
