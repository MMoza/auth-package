<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionId;

interface SessionRepositoryInterface
{
    public function add(Session $session): void;

    public function findById(SessionId $id): ?Session;

    public function findByTokenHash(HashedSessionToken $tokenHash): ?Session;

    public function update(Session $session): void;

    /**
     * Revokes every session of the user that is not revoked yet.
     *
     * @return int the number of sessions revoked
     */
    public function revokeAllForUser(UserId $userId, DateTimeImmutable $now): int;
}
