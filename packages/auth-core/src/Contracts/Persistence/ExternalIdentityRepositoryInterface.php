<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;

interface ExternalIdentityRepositoryInterface
{
    public function findByProviderAndSubject(ProviderId $providerId, ExternalSubject $subject): ?ExternalIdentity;

    /**
     * @return list<ExternalIdentity>
     */
    public function findByUserId(UserId $userId): array;

    /**
     * @throws DuplicateExternalIdentityException when the pair of provider and subject is already linked
     */
    public function add(ExternalIdentity $identity): void;

    public function remove(ExternalIdentity $identity): void;
}
