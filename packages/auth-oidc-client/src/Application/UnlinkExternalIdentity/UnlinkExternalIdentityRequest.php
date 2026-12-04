<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\UnlinkExternalIdentity;

final readonly class UnlinkExternalIdentityRequest
{
    public function __construct(
        public string $userId,
        public string $providerId,
        public string $currentPassword,
    ) {
    }
}
