<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\RevokeAllSessions;

final readonly class RevokeAllSessionsRequest
{
    public function __construct(public string $userId)
    {
    }
}
