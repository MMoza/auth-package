<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\PurgePendingRegistrations;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;

/**
 * Deletes the accounts that are still pending email verification after the
 * retention period, so that their addresses are freed again (ADR 0024).
 *
 * The retention is measured from the newest verification request. Deleting the
 * account also deletes its request, through the foreign key.
 *
 * It is meant for a scheduled task, not for every request.
 */
final readonly class PurgePendingRegistrations
{
    public function __construct(
        private UserRepositoryInterface $users,
        private ClockInterface $clock,
        private PendingRegistrationPolicy $policy,
    ) {
    }

    /**
     * @return int the number of deleted accounts
     */
    public function execute(): int
    {
        return $this->users->purgePendingVerification(
            $this->policy->purgeBefore($this->clock->now()),
        );
    }
}
