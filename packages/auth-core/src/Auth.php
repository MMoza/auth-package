<?php

declare(strict_types=1);

namespace PhpAuth\Core;

use PhpAuth\Core\Application\ChangePassword\ChangePassword;
use PhpAuth\Core\Application\ChangePassword\ChangePasswordRequest;
use PhpAuth\Core\Application\CompleteRegistration\CompleteRegistration;
use PhpAuth\Core\Application\Exception\EmailVerificationUnavailableException;
use PhpAuth\Core\Application\Exception\PasswordResetUnavailableException;
use PhpAuth\Core\Application\Exception\RegistrationRequiresVerificationException;
use PhpAuth\Core\Application\HasLocalPassword\HasLocalPassword;
use PhpAuth\Core\Application\Login\LoginUser;
use PhpAuth\Core\Application\Login\LoginUserRequest;
use PhpAuth\Core\Application\Login\LoginUserResult;
use PhpAuth\Core\Application\Logout\LogoutUser;
use PhpAuth\Core\Application\Logout\LogoutUserRequest;
use PhpAuth\Core\Application\PurgeExpiredPasswordResetRequests\PurgeExpiredPasswordResetRequests;
use PhpAuth\Core\Application\PurgePendingRegistrations\PurgePendingRegistrations;
use PhpAuth\Core\Application\PurgeSessions\PurgeSessions;
use PhpAuth\Core\Application\Register\RegisterUser;
use PhpAuth\Core\Application\Register\RegisterUserRequest;
use PhpAuth\Core\Application\Register\RegisterUserResult;
use PhpAuth\Core\Application\RequestPasswordReset\RequestPasswordReset;
use PhpAuth\Core\Application\ResetPassword\ResetPassword;
use PhpAuth\Core\Application\RevokeAllSessions\RevokeAllSessions;
use PhpAuth\Core\Application\RevokeAllSessions\RevokeAllSessionsRequest;
use PhpAuth\Core\Application\RevokeSession\RevokeSession;
use PhpAuth\Core\Application\RevokeSession\RevokeSessionRequest;
use PhpAuth\Core\Application\StartRegistration\StartRegistration;
use PhpAuth\Core\Application\ValidateSession\ValidateSession;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionRequest;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionResult;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Notification\PasswordResetSenderInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Security\SessionTokenGeneratorInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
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
        public PasswordResetRequestRepositoryInterface $passwordResetRequests,
        public TransactionManagerInterface $transactions,
        public ClockInterface $clock,
        public PasswordHasherInterface $passwordHasher,
        public IdGeneratorInterface $idGenerator,
        public SessionTokenGeneratorInterface $tokenGenerator,
        public SessionExpirationPolicy $sessionPolicy,
        public PasswordResetPolicy $passwordResetPolicy,
        public AuthRateLimiters $rateLimiters = new AuthRateLimiters(),
        public ?PasswordResetSenderInterface $passwordResetSender = null,
        public ?EmailVerification $emailVerification = null,
        public ?PendingRegistrationPolicy $pendingRegistrationPolicy = null,
    ) {
    }

    /**
     * Registers a local user directly, with an email address and a password.
     *
     * @throws RegistrationRequiresVerificationException when the instance is
     *                                                   configured for registration with email verification
     */
    public function register(string $email, string $password): RegisterUserResult
    {
        if ($this->emailVerification !== null) {
            throw new RegistrationRequiresVerificationException(
                'Registration requires email verification: use startRegistration() and completeRegistration().',
            );
        }

        return (new RegisterUser(
            $this->users,
            $this->credentials,
            $this->passwordHasher,
            $this->idGenerator,
            $this->clock,
            $this->transactions,
            $this->rateLimiters->register,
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
            $this->rateLimiters->login,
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

    /**
     * Starts a password reset. The outcome is the same whether the address
     * exists or not, so it cannot be used to enumerate users.
     *
     * @throws PasswordResetUnavailableException when no sender is configured
     */
    public function requestPasswordReset(string $email): void
    {
        if ($this->passwordResetSender === null) {
            throw new PasswordResetUnavailableException('No password reset sender is configured.');
        }

        (new RequestPasswordReset(
            $this->users,
            $this->passwordResetRequests,
            $this->passwordResetSender,
            $this->clock,
            $this->passwordResetPolicy,
            $this->rateLimiters->passwordReset,
        ))->execute($email);
    }

    public function resetPassword(string $token, string $newPassword): void
    {
        (new ResetPassword(
            $this->users,
            $this->credentials,
            $this->passwordResetRequests,
            $this->sessions,
            $this->passwordHasher,
            $this->idGenerator,
            $this->clock,
            $this->transactions,
        ))->execute($token, $newPassword);
    }

    /**
     * Starts a registration: it creates a pending account and delivers a link
     * where the person chooses a password. The outcome is the same whether the
     * address is unknown, pending verification or already registered.
     *
     * @throws EmailVerificationUnavailableException when the instance has no
     *                                               email verification configured
     */
    public function startRegistration(string $email): void
    {
        if ($this->emailVerification === null) {
            throw new EmailVerificationUnavailableException('Email verification is not configured.');
        }

        (new StartRegistration(
            $this->users,
            $this->emailVerification,
            $this->idGenerator,
            $this->clock,
            $this->transactions,
            $this->rateLimiters->registration,
        ))->execute($email);
    }

    /**
     * Completes a registration: it verifies the email address, sets the
     * password and activates the account. The token is single use.
     *
     * @throws EmailVerificationUnavailableException when the instance has no
     *                                               email verification configured
     */
    public function completeRegistration(string $token, string $password): void
    {
        if ($this->emailVerification === null) {
            throw new EmailVerificationUnavailableException('Email verification is not configured.');
        }

        (new CompleteRegistration(
            $this->users,
            $this->credentials,
            $this->emailVerification,
            $this->passwordHasher,
            $this->idGenerator,
            $this->clock,
            $this->transactions,
        ))->execute($token, $password);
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

    /**
     * Deletes the accounts that are still pending email verification after the
     * retention period. Intended for a scheduled task, not for every request.
     *
     * @return int the number of deleted accounts
     */
    public function purgePendingRegistrations(): int
    {
        return (new PurgePendingRegistrations(
            $this->users,
            $this->clock,
            $this->pendingRegistrationPolicy ?? PendingRegistrationPolicy::default(),
        ))->execute();
    }

    /**
     * Deletes the password reset requests that have expired. Intended for a
     * scheduled task, not for every request.
     *
     * @return int the number of deleted requests
     */
    public function purgeExpiredPasswordResetRequests(): int
    {
        return (new PurgeExpiredPasswordResetRequests($this->passwordResetRequests, $this->clock))->execute();
    }
}
