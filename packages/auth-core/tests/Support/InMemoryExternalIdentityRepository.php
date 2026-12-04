<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;

final class InMemoryExternalIdentityRepository implements ExternalIdentityRepositoryInterface
{
    /** @var array<string, ExternalIdentity> */
    private array $identities = [];

    public function findByProviderAndSubject(ProviderId $providerId, ExternalSubject $subject): ?ExternalIdentity
    {
        return $this->identities[$this->key($providerId, $subject)] ?? null;
    }

    public function findByUserId(UserId $userId): array
    {
        $found = [];

        foreach ($this->identities as $identity) {
            if ($identity->belongsTo($userId)) {
                $found[] = $identity;
            }
        }

        return $found;
    }

    public function add(ExternalIdentity $identity): void
    {
        $key = $this->key($identity->providerId(), $identity->subject());

        if (isset($this->identities[$key])) {
            throw new DuplicateExternalIdentityException('The external identity is already linked.');
        }

        $this->identities[$key] = $identity;
    }

    public function remove(ExternalIdentity $identity): void
    {
        unset($this->identities[$this->key($identity->providerId(), $identity->subject())]);
    }

    /**
     * @return list<ExternalIdentity>
     */
    public function all(): array
    {
        return array_values($this->identities);
    }

    private function key(ProviderId $providerId, ExternalSubject $subject): string
    {
        return $providerId->toString() . '|' . $subject->toString();
    }
}
