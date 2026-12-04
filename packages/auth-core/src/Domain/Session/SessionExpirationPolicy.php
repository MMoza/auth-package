<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Session;

use DateInterval;
use DateTimeImmutable;

/**
 * Expiration policy of a session (ADR 0007).
 *
 * A session expires when the absolute lifetime is reached or when the idle
 * timeout elapses without activity, whichever happens first. Both durations are
 * expressed in seconds and the idle timeout cannot exceed the absolute
 * lifetime.
 */
final readonly class SessionExpirationPolicy
{
    public const int DEFAULT_ABSOLUTE_LIFETIME_SECONDS = 43200;
    public const int DEFAULT_IDLE_TIMEOUT_SECONDS = 1800;

    private function __construct(
        private int $absoluteLifetimeSeconds,
        private int $idleTimeoutSeconds,
    ) {
    }

    public static function default(): self
    {
        return new self(self::DEFAULT_ABSOLUTE_LIFETIME_SECONDS, self::DEFAULT_IDLE_TIMEOUT_SECONDS);
    }

    public static function create(int $absoluteLifetimeSeconds, int $idleTimeoutSeconds): self
    {
        if ($absoluteLifetimeSeconds < 1) {
            throw new InvalidSessionExpirationPolicyException('The absolute lifetime must be at least one second.');
        }

        if ($idleTimeoutSeconds < 1) {
            throw new InvalidSessionExpirationPolicyException('The idle timeout must be at least one second.');
        }

        if ($idleTimeoutSeconds > $absoluteLifetimeSeconds) {
            throw new InvalidSessionExpirationPolicyException('The idle timeout must not exceed the absolute lifetime.');
        }

        return new self($absoluteLifetimeSeconds, $idleTimeoutSeconds);
    }

    public function absoluteLifetimeSeconds(): int
    {
        return $this->absoluteLifetimeSeconds;
    }

    public function idleTimeoutSeconds(): int
    {
        return $this->idleTimeoutSeconds;
    }

    public function absoluteExpiresAt(DateTimeImmutable $createdAt): DateTimeImmutable
    {
        return $createdAt->add(new DateInterval('PT' . $this->absoluteLifetimeSeconds . 'S'));
    }

    public function idleExpiresAt(DateTimeImmutable $lastActivityAt): DateTimeImmutable
    {
        return $lastActivityAt->add(new DateInterval('PT' . $this->idleTimeoutSeconds . 'S'));
    }
}
