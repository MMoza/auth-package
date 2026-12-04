<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\ListExternalIdentities;

use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Returns the external identities linked to an account.
 */
final readonly class ListExternalIdentities
{
    public function __construct(private ExternalIdentityRepositoryInterface $externalIdentities)
    {
    }

    /**
     * @return list<ExternalIdentity>
     */
    public function execute(string $userId): array
    {
        return $this->externalIdentities->findByUserId(UserId::fromString($userId));
    }
}
