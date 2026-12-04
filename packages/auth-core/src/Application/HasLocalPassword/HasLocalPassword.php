<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\HasLocalPassword;

use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Tells whether an account can authenticate with a local password.
 */
final readonly class HasLocalPassword
{
    public function __construct(private CredentialRepositoryInterface $credentials)
    {
    }

    public function execute(string $userId): bool
    {
        return $this->credentials->findByUserId(UserId::fromString($userId)) !== null;
    }
}
