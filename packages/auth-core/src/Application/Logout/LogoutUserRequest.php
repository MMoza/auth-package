<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Logout;

final readonly class LogoutUserRequest
{
    public function __construct(public string $token)
    {
    }
}
