<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\SetLocalPassword;

final readonly class SetLocalPasswordRequest
{
    public function __construct(
        public string $authenticatedUserId,
        public string $proof,
        public string $newPassword,
    ) {
    }
}
