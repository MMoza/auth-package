<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\ResetPassword;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordResetTokenException;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PlainPassword;

/**
 * Sets a new password with a reset token.
 *
 * The token is single use, and every session of the account is revoked
 * (ADR 0022). An account without a local credential, created by a federated
 * login, gets one here.
 */
final readonly class ResetPassword
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private PasswordResetRequestRepositoryInterface $requests,
        private SessionRepositoryInterface $sessions,
        private PasswordHasherInterface $passwordHasher,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @throws InvalidPasswordResetTokenException when the token is malformed, unknown, expired or already used
     * @throws \PhpAuth\Core\Domain\Credentials\InvalidPasswordException when the new password does not meet the policy
     */
    public function execute(string $token, string $newPassword): void
    {
        $now = $this->clock->now();
        $request = $this->requests->findByTokenHash(
            HashedPasswordResetToken::fromToken(PasswordResetToken::fromString($token)),
        );

        if ($request === null || $request->isExpiredAt($now)) {
            throw new InvalidPasswordResetTokenException('The password reset token is not valid.');
        }

        $user = $this->users->findById($request->userId());

        if ($user === null || !$user->canAuthenticate()) {
            throw new InvalidPasswordResetTokenException('The password reset token is not valid.');
        }

        $passwordHash = $this->passwordHasher->hash(PlainPassword::fromString($newPassword)->toString());

        $this->transactions->transactional(function () use ($request, $user, $passwordHash, $now): void {
            $credential = $this->credentials->findByUserId($user->id());

            if ($credential === null) {
                $this->credentials->add(Credential::create(
                    CredentialId::fromString($this->idGenerator->generate()),
                    $user->id(),
                    $passwordHash,
                    $now,
                ));
            } else {
                $credential->changePasswordHash($passwordHash, $now);
                $this->credentials->update($credential);
            }

            $this->requests->remove($request);
            $this->sessions->revokeAllForUser($user->id(), $now);
        });
    }
}
