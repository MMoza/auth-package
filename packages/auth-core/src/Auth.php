<?php

declare(strict_types=1);

namespace PhpAuth\Core;

use PhpAuth\Core\Application\ChangePassword\ChangePassword;
use PhpAuth\Core\Application\ChangePassword\ChangePasswordRequest;
use PhpAuth\Core\Application\HasLocalPassword\HasLocalPassword;
use PhpAuth\Core\Application\Login\LoginUser;
use PhpAuth\Core\Application\Login\LoginUserRequest;
use PhpAuth\Core\Application\Login\LoginUserResult;
use PhpAuth\Core\Application\Logout\LogoutUser;
use PhpAuth\Core\Application\Logout\LogoutUserRequest;
use PhpAuth\Core\Application\PurgeSessions\PurgeSessions;
use PhpAuth\Core\Application\Register\RegisterUser;
use PhpAuth\Core\Application\Register\RegisterUserRequest;
use PhpAuth\Core\Application\Register\RegisterUserResult;
use PhpAuth\Core\Application\RevokeAllSessions\RevokeAllSessions;
use PhpAuth\Core\Application\RevokeAllSessions\RevokeAllSessionsRequest;
use PhpAuth\Core\Application\RevokeSession\RevokeSession;
use PhpAuth\Core\Application\RevokeSession\RevokeSessionRequest;
use PhpAuth\Core\Application\ValidateSession\ValidateSession;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionRequest;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionResult;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Contracts\Security\SessionTokenGeneratorInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;

/**
 * Entry point of the local authentication: one object that wires the use cases
 * of the core and exposes them as a small, explicit API (ADR 0020).
 *
 * The collaborators are public so that other packages, such as the OpenID
 * Connect client, can be wired from the same instance.
 */
final readonly class Auth
{
    public function __construct(
        public UserRepositoryInterface $users,
        public CredentialRepositoryInterface $credentials,
        public SessionRepositoryInterface $sessions,
        public ExternalIdentityRepositoryInterface $externalIdentities,
        public TransactionManagerInterface $transactions,
        public ClockInterface $clock,
        public PasswordHasherInterface $passwordHasher,
        public IdGeneratorInterface $idGenerator,
        public SessionTokenGeneratorInterface $tokenGenerator,
        public SessionExpirationPolicy $sessionPolicy,
        public ?RateLimiterInterface $loginRateLimiter = null,
        public ?RateLimiterInterface $registerRateLimiter = null,
    ) {
    }

    public function register(string $email, string $password): RegisterUserResult
    {
        return (new RegisterUser(
            $this->users,
            $this->credentials,
            $this->passwordHasher,
            $this->idGenerator,
            $this->clock,
            $this->transactions,
            $this->registerRateLimiter,
        ))->execute(new RegisterUserRequest($email, $password));
    }

    public function login(string $email, string $password): LoginUserResult
    {
        return (new LoginUser(
            $this->users,
            $this->credentials,
            $this->sessions,
            $this->passwordHasher,
            $this->tokenGenerator,
            $this->idGenerator,
            $this->clock,
            $this->sessionPolicy,
            $this->loginRateLimiter,
        ))->execute(new LoginUserRequest($email, $password));
    }

    public function validateSession(string $token): ?ValidateSessionResult
    {
        return (new ValidateSession(
            $this->users,
            $this->sessions,
            $this->clock,
            $this->sessionPolicy,
        ))->execute(new ValidateSessionRequest($token));
    }

    public function logout(string $token): void
    {
        (new LogoutUser($this->sessions, $this->clock))->execute(new LogoutUserRequest($token));
    }

    public function changePassword(string $userId, string $currentPassword, string $newPassword): void
    {
        (new ChangePassword(
            $this->users,
            $this->credentials,
            $this->sessions,
            $this->passwordHasher,
            $this->clock,
            $this->transactions,
        ))->execute(new ChangePasswordRequest($userId, $currentPassword, $newPassword));
    }

    public function revokeSession(string $userId, string $sessionId): void
    {
        (new RevokeSession($this->sessions, $this->clock))->execute(new RevokeSessionRequest($userId, $sessionId));
    }

    public function revokeAllSessions(string $userId): int
    {
        return (new RevokeAllSessions($this->sessions, $this->clock))->execute(new RevokeAllSessionsRequest($userId));
    }

    public function hasLocalPassword(string $userId): bool
    {
        return (new HasLocalPassword($this->credentials))->execute($userId);
    }

    /**
     * @return list<ExternalIdentity>
     */
    public function externalIdentitiesOf(string $userId): array
    {
        return $this->externalIdentities->findByUserId(UserId::fromString($userId));
    }

    /**
     * Deletes the sessions that can no longer be used. Intended for a scheduled
     * task, not for every request.
     *
     * @return int the number of deleted sessions
     */
    public function purgeSessions(): int
    {
        return (new PurgeSessions($this->sessions, $this->clock, $this->sessionPolicy))->execute();
    }
}
