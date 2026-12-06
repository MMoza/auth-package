<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\CompleteRegistration;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\InvalidEmailVerificationTokenException;
use PhpAuth\Core\EmailVerification;

/**
 * Completes a registration: verifies the email address, sets the password and
 * activates the account (ADR 0023).
 *
 * The token is single use.
 */
final readonly class CompleteRegistration
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private EmailVerification $verification,
        private PasswordHasherInterface $passwordHasher,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @throws InvalidEmailVerificationTokenException when the token is malformed, unknown, expired or already used
     * @throws InvalidPasswordException               when the password does not meet the policy
     */
    public function execute(string $token, string $password): void
    {
        $now = $this->clock->now();
        $request = $this->verification->requests->findByTokenHash(
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::fromString($token)),
        );

        if ($request === null || $request->isExpiredAt($now)) {
            throw new InvalidEmailVerificationTokenException('The email verification token is not valid.');
        }

        $user = $this->users->findById($request->userId());

        if ($user === null || !$user->status()->isPendingVerification()) {
            throw new InvalidEmailVerificationTokenException('The email verification token is not valid.');
        }

        $passwordHash = $this->passwordHasher->hash(PlainPassword::fromString($password)->toString());

        $this->transactions->transactional(function () use ($user, $request, $passwordHash, $now): void {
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

            $user->verifyEmail($now);
            $this->users->update($user);
            $this->verification->requests->remove($request);
        });
    }
}
