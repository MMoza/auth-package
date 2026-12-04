<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\SetLocalPassword;

use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\DuplicateCredentialException;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Exception\InvalidPasswordSetupProofException;
use PhpAuth\Oidc\Exception\PasswordAlreadySetException;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;

/**
 * Sets the local password of an account that has none, using the proof issued
 * by VerifyPasswordSetup (ADR 0019).
 *
 * Existing sessions are not revoked: the step-up already proved that the
 * account is controlled by the person at the provider.
 */
final readonly class SetLocalPassword
{
    public function __construct(
        private SignedPasswordSetupProof $proofs,
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private PasswordHasherInterface $passwordHasher,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @throws InvalidPasswordSetupProofException when the proof is not valid for this account
     * @throws UserNotFoundException              when the user does not exist
     * @throws UserCannotAuthenticateException    when the user is not allowed to authenticate
     * @throws InvalidPasswordException           when the new password does not meet the policy
     * @throws PasswordAlreadySetException        when the account already has a local password
     */
    public function execute(SetLocalPasswordRequest $request): void
    {
        $now = $this->clock->now();
        $userId = UserId::fromString($request->authenticatedUserId);
        $this->proofs->verify($request->proof, $userId, $now);

        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new UserNotFoundException('The user does not exist.');
        }

        if (!$user->canAuthenticate()) {
            throw new UserCannotAuthenticateException('The user is not allowed to authenticate.');
        }

        $passwordHash = $this->passwordHasher->hash(PlainPassword::fromString($request->newPassword)->toString());
        $credential = Credential::create(
            CredentialId::fromString($this->idGenerator->generate()),
            $userId,
            $passwordHash,
            $now,
        );

        try {
            $this->transactions->transactional(function () use ($credential): void {
                $this->credentials->add($credential);
            });
        } catch (DuplicateCredentialException $exception) {
            // The account already had a password, or another request set it.
            throw new PasswordAlreadySetException('The account already has a local password.', 0, $exception);
        }
    }
}
