<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;

interface EmailVerificationRequestRepositoryInterface
{
    /**
     * Stores the request, replacing any previous one of the same user.
     */
    public function add(EmailVerificationRequest $request): void;

    public function findByTokenHash(HashedEmailVerificationToken $tokenHash): ?EmailVerificationRequest;

    public function remove(EmailVerificationRequest $request): void;
}
