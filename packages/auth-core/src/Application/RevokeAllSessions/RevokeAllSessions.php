<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\RevokeAllSessions;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Revokes every session of a user.
 */
final readonly class RevokeAllSessions
{
    public function __construct(
        private SessionRepositoryInterface $sessions,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return int the number of sessions revoked
     */
    public function execute(RevokeAllSessionsRequest $request): int
    {
        return $this->sessions->revokeAllForUser(UserId::fromString($request->userId), $this->clock->now());
    }
}
