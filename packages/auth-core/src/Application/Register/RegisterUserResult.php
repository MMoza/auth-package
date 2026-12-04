<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Register;

use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\UserId;

final readonly class RegisterUserResult
{
    public function __construct(
        public UserId $userId,
        public Email $email,
    ) {
    }
}
