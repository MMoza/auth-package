<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Retention of the accounts pending email verification.
 *
 * The account is kept while its newest verification request could still lead
 * to a registration, and for a while after that, so that the address is not
 * freed too early. The retention is measured from the newest request, not from
 * the creation: asking for a new link restarts the countdown (ADR 0024).
 */
final readonly class PendingRegistrationPolicy
{
    public const int DEFAULT_RETENTION_SECONDS = 604800;

    private function __construct(private int $retentionSeconds)
    {
    }

    public static function default(): self
    {
        return new self(self::DEFAULT_RETENTION_SECONDS);
    }

    public static function create(int $retentionSeconds): self
    {
        if ($retentionSeconds < 1) {
            throw new InvalidArgumentException('The pending registration must be retained at least one second.');
        }

        return new self($retentionSeconds);
    }

    public function retentionSeconds(): int
    {
        return $this->retentionSeconds;
    }

    /**
     * Instant before which a pending account can be deleted.
     */
    public function purgeBefore(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->modify('-' . $this->retentionSeconds . ' seconds');
    }
}
