<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Logout;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\InvalidSessionTokenException;
use PhpAuth\Core\Domain\Session\SessionToken;

/**
 * Revokes the session identified by its token.
 */
final readonly class LogoutUser
{
    public function __construct(
        private SessionRepositoryInterface $sessions,
        private ClockInterface $clock,
    ) {
    }

    /**
     * A malformed, unknown or already revoked token is not an error (ADR 0014).
     */
    public function execute(LogoutUserRequest $request): void
    {
        try {
            $token = SessionToken::fromString($request->token);
        } catch (InvalidSessionTokenException) {
            return;
        }

        $session = $this->sessions->findByTokenHash(HashedSessionToken::fromToken($token));

        if ($session === null || $session->isRevoked()) {
            return;
        }

        $session->revoke($this->clock->now());
        $this->sessions->update($session);
    }
}
