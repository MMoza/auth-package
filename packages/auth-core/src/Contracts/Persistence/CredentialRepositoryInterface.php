<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\DuplicateCredentialException;
use PhpAuth\Core\Domain\Identity\UserId;

interface CredentialRepositoryInterface
{
    /**
     * Returns the local credential of a user, or null when the user has none.
     */
    public function findByUserId(UserId $userId): ?Credential;

    /**
     * @throws DuplicateCredentialException when the user already has a local credential
     */
    public function add(Credential $credential): void;

    public function update(Credential $credential): void;
}
