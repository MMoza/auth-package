<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\PurgeSessions;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;

/**
 * Deletes the sessions that can no longer be used: revoked, expired by
 * absolute lifetime or expired by inactivity.
 *
 * It is meant for a scheduled task, so that the table does not grow without
 * limit (ADR 0021).
 */
final readonly class PurgeSessions
{
    public function __construct(
        private SessionRepositoryInterface $sessions,
        private ClockInterface $clock,
        private SessionExpirationPolicy $policy,
    ) {
    }

    /**
     * @return int the number of deleted sessions
     */
    public function execute(): int
    {
        return $this->sessions->purge($this->clock->now(), $this->policy);
    }
}
