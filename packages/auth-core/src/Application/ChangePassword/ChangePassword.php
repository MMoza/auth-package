<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\ChangePassword;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Changes the local password of a user and revokes all of their sessions.
 */
final readonly class ChangePassword
{
    private const string INVALID_CREDENTIALS = 'The current password is not valid.';

    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private SessionRepositoryInterface $sessions,
        private PasswordHasherInterface $passwordHasher,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @throws UserNotFoundException            when the user does not exist
     * @throws InvalidCredentialsException      when the current password is not valid
     * @throws UserCannotAuthenticateException  when the user is not allowed to authenticate
     * @throws \PhpAuth\Core\Domain\Credentials\InvalidPasswordException when the new password does not meet the policy
     */
    public function execute(ChangePasswordRequest $request): void
    {
        $userId = UserId::fromString($request->userId);
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new UserNotFoundException('The user does not exist.');
        }

        if (!$user->canAuthenticate()) {
            throw new UserCannotAuthenticateException('The user is not allowed to authenticate.');
        }

        $credential = $this->credentials->findByUserId($userId);

        // An oversized password cannot have been registered, so it is rejected
        // without spending time on a verification.
        if (
            $credential === null
            || strlen($request->currentPassword) > PlainPassword::MAX_LENGTH
            || !$this->passwordHasher->verify($request->currentPassword, $credential->passwordHash())
        ) {
            throw new InvalidCredentialsException(self::INVALID_CREDENTIALS);
        }

        $passwordHash = $this->passwordHasher->hash(PlainPassword::fromString($request->newPassword)->toString());
        $now = $this->clock->now();

        $this->transactions->transactional(function () use ($credential, $passwordHash, $userId, $now): void {
            $credential->changePasswordHash($passwordHash, $now);
            $this->credentials->update($credential);
            $this->sessions->revokeAllForUser($userId, $now);
        });
    }
}
