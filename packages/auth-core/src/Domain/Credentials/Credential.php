<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;

/**
 * Local credential of a user.
 *
 * The MVP allows at most one local credential per user (ADR 0008). The entity
 * only holds the password hash.
 */
final class Credential
{
    private function __construct(
        private readonly CredentialId $id,
        private readonly UserId $userId,
        private HashedPassword $passwordHash,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {
        if ($updatedAt < $createdAt) {
            throw new InvalidTimestampException('updatedAt must not be earlier than createdAt.');
        }
    }

    public static function create(
        CredentialId $id,
        UserId $userId,
        HashedPassword $passwordHash,
        DateTimeImmutable $now,
    ): self {
        return new self($id, $userId, $passwordHash, $now, $now);
    }

    /**
     * Rebuilds a credential from persisted data. The invariants are validated again.
     */
    public static function reconstitute(
        CredentialId $id,
        UserId $userId,
        HashedPassword $passwordHash,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
    ): self {
        return new self($id, $userId, $passwordHash, $createdAt, $updatedAt);
    }

    public function id(): CredentialId
    {
        return $this->id;
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function passwordHash(): HashedPassword
    {
        return $this->passwordHash;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function changePasswordHash(HashedPassword $passwordHash, DateTimeImmutable $now): void
    {
        if ($now < $this->createdAt) {
            throw new InvalidTimestampException('The password change instant must not be earlier than createdAt.');
        }

        $this->passwordHash = $passwordHash;
        $this->updatedAt = $now;
    }
}
