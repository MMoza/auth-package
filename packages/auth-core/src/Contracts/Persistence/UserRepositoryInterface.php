<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;

interface UserRepositoryInterface
{
    public function findByEmail(Email $email): ?User;

    /**
     * @throws DuplicateEmailException when the email address is already stored
     */
    public function add(User $user): void;
}
