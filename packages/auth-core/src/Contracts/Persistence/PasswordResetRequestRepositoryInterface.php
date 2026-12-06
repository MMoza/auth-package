<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use DateTimeImmutable;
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

    /**
     * Deletes the requests that have expired at the given instant.
     *
     * @return int the number of deleted requests
     */
    public function purgeExpired(DateTimeImmutable $now): int;
}
