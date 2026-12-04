<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Register;

final readonly class RegisterUserRequest
{
    public function __construct(
        public string $email,
        public string $password,
    ) {
    }
}
