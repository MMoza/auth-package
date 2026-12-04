<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Session;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;

/**
 * Local authenticated session.
 *
 * Only the hash of the token is held by the entity. A session is valid while it
 * is not revoked and neither the absolute lifetime nor the idle timeout has
 * elapsed (ADR 0007).
 */
final class Session
{
    private function __construct(
        private readonly SessionId $id,
        private readonly UserId $userId,
        private readonly HashedSessionToken $tokenHash,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $lastActivityAt,
        private readonly DateTimeImmutable $expiresAt,
        private ?DateTimeImmutable $revokedAt,
    ) {
        if ($expiresAt <= $createdAt) {
            throw new InvalidTimestampException('expiresAt must be later than createdAt.');
        }

        if ($lastActivityAt < $createdAt) {
            throw new InvalidTimestampException('lastActivityAt must not be earlier than createdAt.');
        }

        if ($lastActivityAt >= $expiresAt) {
            throw new InvalidTimestampException('lastActivityAt must be earlier than expiresAt.');
        }

        if ($revokedAt !== null && $revokedAt < $createdAt) {
            throw new InvalidTimestampException('revokedAt must not be earlier than createdAt.');
        }
    }

    public static function start(
        SessionId $id,
        UserId $userId,
        HashedSessionToken $tokenHash,
        DateTimeImmutable $now,
        SessionExpirationPolicy $policy,
    ): self {
        return new self($id, $userId, $tokenHash, $now, $now, $policy->absoluteExpiresAt($now), null);
    }

    /**
     * Rebuilds a session from persisted data. The invariants are validated again.
     */
    public static function reconstitute(
        SessionId $id,
        UserId $userId,
        HashedSessionToken $tokenHash,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $lastActivityAt,
        DateTimeImmutable $expiresAt,
        ?DateTimeImmutable $revokedAt,
    ): self {
        return new self($id, $userId, $tokenHash, $createdAt, $lastActivityAt, $expiresAt, $revokedAt);
    }

    public function id(): SessionId
    {
        return $this->id;
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function tokenHash(): HashedSessionToken
    {
        return $this->tokenHash;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function lastActivityAt(): DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function revokedAt(): ?DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function isRevoked(): bool
    {
        return $this->revokedAt !== null;
    }

    public function isExpiredAt(DateTimeImmutable $now, SessionExpirationPolicy $policy): bool
    {
        return $now >= $this->expiresAt || $now >= $policy->idleExpiresAt($this->lastActivityAt);
    }

    public function isValidAt(DateTimeImmutable $now, SessionExpirationPolicy $policy): bool
    {
        return !$this->isRevoked() && !$this->isExpiredAt($now, $policy);
    }

    /**
     * Records activity on a valid session.
     *
     * lastActivityAt never moves backwards, so small clock adjustments do not
     * shorten the idle window.
     */
    public function recordActivity(DateTimeImmutable $now, SessionExpirationPolicy $policy): void
    {
        if (!$this->isValidAt($now, $policy)) {
            throw new SessionNotValidException('Activity cannot be recorded on a revoked or expired session.');
        }

        if ($now > $this->lastActivityAt) {
            $this->lastActivityAt = $now;
        }
    }

    /**
     * Revokes the session. Revoking twice keeps the first revocation instant.
     */
    public function revoke(DateTimeImmutable $now): void
    {
        if ($this->revokedAt !== null) {
            return;
        }

        if ($now < $this->createdAt) {
            throw new InvalidTimestampException('The revocation instant must not be earlier than createdAt.');
        }

        $this->revokedAt = $now;
    }
}
