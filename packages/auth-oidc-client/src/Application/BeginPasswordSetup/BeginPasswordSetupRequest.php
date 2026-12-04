<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\BeginPasswordSetup;

final readonly class BeginPasswordSetupRequest
{
    public function __construct(
        public string $userId,
        public string $providerId,
    ) {
    }
}
