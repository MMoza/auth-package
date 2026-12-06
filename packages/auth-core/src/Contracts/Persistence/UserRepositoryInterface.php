<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;

interface UserRepositoryInterface
{
    public function findByEmail(Email $email): ?User;

    public function findById(UserId $id): ?User;

    /**
     * @throws DuplicateEmailException when the email address is already stored
     */
    public function add(User $user): void;

    /**
     * Persists the status of an existing user.
     */
    public function update(User $user): void;

    /**
     * Deletes the accounts pending email verification whose newest verification
     * request, or creation instant when there is no request, is not later than
     * the given instant.
     *
     * @return int the number of deleted accounts
     */
    public function purgePendingVerification(DateTimeImmutable $lastRequestBefore): int;
}
