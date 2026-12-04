<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\ChangePassword;

final readonly class ChangePasswordRequest
{
    public function __construct(
        public string $userId,
        public string $currentPassword,
        public string $newPassword,
    ) {
    }
}
