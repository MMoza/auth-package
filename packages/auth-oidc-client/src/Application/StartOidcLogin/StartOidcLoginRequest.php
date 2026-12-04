<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\StartOidcLogin;

final readonly class StartOidcLoginRequest
{
    public function __construct(public string $providerId)
    {
    }
}
