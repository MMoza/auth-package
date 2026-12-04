<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\ValidateSession;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\SessionId;

final readonly class ValidateSessionResult
{
    public function __construct(
        public UserId $userId,
        public SessionId $sessionId,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
