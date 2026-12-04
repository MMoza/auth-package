<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\UnlinkExternalIdentity;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\LocalPasswordRequiredException;

/**
 * Removes the link between an account and an external identity.
 *
 * The current password is required, and every session of the user is revoked
 * (ADR 0016). Because a local password is required, the account always keeps
 * a way to authenticate.
 */
final readonly class UnlinkExternalIdentity
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private ExternalIdentityRepositoryInterface $externalIdentities,
        private SessionRepositoryInterface $sessions,
        private PasswordHasherInterface $passwordHasher,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @throws UserNotFoundException               when the user does not exist
     * @throws UserCannotAuthenticateException     when the user is not allowed to authenticate
     * @throws LocalPasswordRequiredException      when the account has no local password
     * @throws InvalidCredentialsException         when the current password is not valid
     * @throws ExternalIdentityNotFoundException   when the account has no identity for that provider
     */
    public function execute(UnlinkExternalIdentityRequest $request): void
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

        if ($credential === null) {
            throw new LocalPasswordRequiredException(
                'The account has no local password, so identities cannot be unlinked.',
            );
        }

        // An oversized password cannot have been registered, so it is rejected
        // without spending time on a verification.
        if (
            strlen($request->currentPassword) > PlainPassword::MAX_LENGTH
            || !$this->passwordHasher->verify($request->currentPassword, $credential->passwordHash())
        ) {
            throw new InvalidCredentialsException('The current password is not valid.');
        }

        $providerId = ProviderId::fromString($request->providerId);
        $identity = null;

        foreach ($this->externalIdentities->findByUserId($userId) as $candidate) {
            if ($candidate->providerId()->equals($providerId)) {
                $identity = $candidate;

                break;
            }
        }

        if ($identity === null) {
            throw new ExternalIdentityNotFoundException('The account has no identity linked for that provider.');
        }

        $now = $this->clock->now();

        $this->transactions->transactional(function () use ($identity, $userId, $now): void {
            $this->externalIdentities->remove($identity);
            $this->sessions->revokeAllForUser($userId, $now);
        });
    }
}
