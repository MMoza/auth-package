<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;

final class InMemoryExternalIdentityRepository implements ExternalIdentityRepositoryInterface
{
    /** @var array<string, ExternalIdentity> */
    private array $identities = [];

    public function findByProviderAndSubject(ProviderId $providerId, ExternalSubject $subject): ?ExternalIdentity
    {
        return $this->identities[$providerId->toString() . '|' . $subject->toString()] ?? null;
    }

    public function add(ExternalIdentity $identity): void
    {
        $key = $identity->providerId()->toString() . '|' . $identity->subject()->toString();

        if (isset($this->identities[$key])) {
            throw new DuplicateExternalIdentityException('The external identity is already linked.');
        }

        $this->identities[$key] = $identity;
    }

    /**
     * @return list<ExternalIdentity>
     */
    public function all(): array
    {
        return array_values($this->identities);
    }
}
