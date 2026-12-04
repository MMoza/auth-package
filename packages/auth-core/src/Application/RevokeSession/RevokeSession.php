<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\RevokeSession;

use PhpAuth\Core\Application\Exception\SessionNotFoundException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\SessionId;

/**
 * Revokes one session of a user.
 */
final readonly class RevokeSession
{
    public function __construct(
        private SessionRepositoryInterface $sessions,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws SessionNotFoundException when the session does not exist or belongs to another user
     */
    public function execute(RevokeSessionRequest $request): void
    {
        $userId = UserId::fromString($request->userId);
        $session = $this->sessions->findById(SessionId::fromString($request->sessionId));

        if ($session === null || !$session->userId()->equals($userId)) {
            throw new SessionNotFoundException('The session does not exist.');
        }

        if ($session->isRevoked()) {
            return;
        }

        $session->revoke($this->clock->now());
        $this->sessions->update($session);
    }
}
