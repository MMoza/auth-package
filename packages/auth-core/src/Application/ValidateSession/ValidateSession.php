<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\ValidateSession;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\InvalidSessionTokenException;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionToken;

/**
 * Validates a session token and records the activity of the session.
 */
final readonly class ValidateSession
{
    public function __construct(
        private UserRepositoryInterface $users,
        private SessionRepositoryInterface $sessions,
        private ClockInterface $clock,
        private SessionExpirationPolicy $expirationPolicy,
    ) {
    }

    /**
     * Returns null when the token is malformed, unknown, revoked, expired or the
     * user cannot authenticate. The reason is never revealed (ADR 0014).
     */
    public function execute(ValidateSessionRequest $request): ?ValidateSessionResult
    {
        try {
            $token = SessionToken::fromString($request->token);
        } catch (InvalidSessionTokenException) {
            return null;
        }

        $session = $this->sessions->findByTokenHash(HashedSessionToken::fromToken($token));

        if ($session === null) {
            return null;
        }

        $now = $this->clock->now();

        if (!$session->isValidAt($now, $this->expirationPolicy)) {
            return null;
        }

        $user = $this->users->findById($session->userId());

        if ($user === null || !$user->canAuthenticate()) {
            return null;
        }

        $session->recordActivity($now, $this->expirationPolicy);
        $this->sessions->update($session);

        return new ValidateSessionResult($session->userId(), $session->id(), $session->expiresAt());
    }
}
