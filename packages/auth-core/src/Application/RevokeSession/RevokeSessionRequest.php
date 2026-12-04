<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\RevokeSession;

final readonly class RevokeSessionRequest
{
    public function __construct(
        public string $userId,
        public string $sessionId,
    ) {
    }
}
