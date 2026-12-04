<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\ValidateSession;

final readonly class ValidateSessionRequest
{
    public function __construct(public string $token)
    {
    }
}
