<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Login;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\SessionToken;

final readonly class LoginUserResult
{
    public function __construct(
        public SessionToken $token,
        public DateTimeImmutable $expiresAt,
        public UserId $userId,
    ) {
    }
}
