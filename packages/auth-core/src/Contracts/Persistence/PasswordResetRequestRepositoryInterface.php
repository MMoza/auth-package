<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;

interface PasswordResetRequestRepositoryInterface
{
    /**
     * Stores the request, replacing any previous one of the same user.
     */
    public function add(PasswordResetRequest $request): void;

    public function findByTokenHash(HashedPasswordResetToken $tokenHash): ?PasswordResetRequest;

    public function remove(PasswordResetRequest $request): void;
}
