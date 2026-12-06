<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;

/**
 * Pending request to verify the email address of an account.
 *
 * Only the hash of the token is stored. An account has at most one pending
 * request, and the request is deleted as soon as it is used.
 */
final class EmailVerificationRequest
{
    private function __construct(
        private readonly UserId $userId,
        private readonly HashedEmailVerificationToken $tokenHash,
        private readonly DateTimeImmutable $requestedAt,
        private readonly DateTimeImmutable $expiresAt,
    ) {
        if ($expiresAt <= $requestedAt) {
            throw new InvalidTimestampException('expiresAt must be later than requestedAt.');
        }
    }

    public static function create(
        UserId $userId,
        HashedEmailVerificationToken $tokenHash,
        DateTimeImmutable $now,
        EmailVerificationPolicy $policy,
    ): self {
        return new self($userId, $tokenHash, $now, $policy->expiresAt($now));
    }

    /**
     * Rebuilds a request from persisted data. The invariants are validated again.
     */
    public static function reconstitute(
        UserId $userId,
        HashedEmailVerificationToken $tokenHash,
        DateTimeImmutable $requestedAt,
        DateTimeImmutable $expiresAt,
    ): self {
        return new self($userId, $tokenHash, $requestedAt, $expiresAt);
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function tokenHash(): HashedEmailVerificationToken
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
