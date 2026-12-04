<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Login;

final readonly class LoginUserRequest
{
    public function __construct(
        public string $email,
        public string $password,
    ) {
    }
}
