<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;

/**
 * Pending request to reset the password of an account.
 *
 * Only the hash of the token is stored. An account has at most one pending
 * request, and the request is deleted as soon as it is used.
 */
final class PasswordResetRequest
{
    private function __construct(
        private readonly UserId $userId,
        private readonly HashedPasswordResetToken $tokenHash,
        private readonly DateTimeImmutable $requestedAt,
        private readonly DateTimeImmutable $expiresAt,
    ) {
        if ($expiresAt <= $requestedAt) {
            throw new InvalidTimestampException('expiresAt must be later than requestedAt.');
        }
    }

    public static function create(
        UserId $userId,
        HashedPasswordResetToken $tokenHash,
        DateTimeImmutable $now,
        PasswordResetPolicy $policy,
    ): self {
        return new self($userId, $tokenHash, $now, $policy->expiresAt($now));
    }

    /**
     * Rebuilds a request from persisted data. The invariants are validated again.
     */
    public static function reconstitute(
        UserId $userId,
        HashedPasswordResetToken $tokenHash,
        DateTimeImmutable $requestedAt,
        DateTimeImmutable $expiresAt,
    ): self {
        return new self($userId, $tokenHash, $requestedAt, $expiresAt);
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function tokenHash(): HashedPasswordResetToken
    {
        return $this->tokenHash;
    }

    public function requestedAt(): DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isExpiredAt(DateTimeImmutable $now): bool
    {
        return $now >= $this->expiresAt;
    }
}
