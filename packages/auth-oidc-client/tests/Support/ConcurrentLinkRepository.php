<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Support;

use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Repository that behaves as if another callback linked the same identity
 * between the lookup and the insert.
 */
final class ConcurrentLinkRepository implements ExternalIdentityRepositoryInterface
{
    private bool $alreadyFailed = false;

    public function __construct(private readonly ExternalIdentityRepositoryInterface $inner)
    {
    }

    public function findByProviderAndSubject(ProviderId $providerId, ExternalSubject $subject): ?ExternalIdentity
    {
        return $this->inner->findByProviderAndSubject($providerId, $subject);
    }

    public function findByUserId(UserId $userId): array
    {
        return $this->inner->findByUserId($userId);
    }

    public function add(ExternalIdentity $identity): void
    {
        $this->inner->add($identity);

        if (!$this->alreadyFailed) {
            $this->alreadyFailed = true;

            throw new DuplicateExternalIdentityException('The external identity is already linked.');
        }
    }

    public function remove(ExternalIdentity $identity): void
    {
        $this->inner->remove($identity);
    }
}
