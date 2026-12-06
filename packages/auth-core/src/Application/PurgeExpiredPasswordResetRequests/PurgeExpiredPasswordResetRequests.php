<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\PurgeExpiredPasswordResetRequests;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;

/**
 * Deletes the password reset requests that have expired and can no longer be
 * used, so that the table does not grow without limit (ADR 0024).
 *
 * It is meant for a scheduled task, not for every request.
 */
final readonly class PurgeExpiredPasswordResetRequests
{
    public function __construct(
        private PasswordResetRequestRepositoryInterface $requests,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return int the number of deleted requests
     */
    public function execute(): int
    {
        return $this->requests->purgeExpired($this->clock->now());
    }
}
