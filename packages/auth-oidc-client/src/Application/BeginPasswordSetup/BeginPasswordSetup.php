<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\BeginPasswordSetup;

use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginResult;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\PasswordAlreadySetException;
use PhpAuth\Oidc\Security\FlowPurpose;

/**
 * Starts a flow that sets a local password on an account that has none.
 *
 * The account must be authenticated, and the flow asks the provider to
 * authenticate the user again (ADR 0019), so a stolen session cannot turn
 * itself into a permanent password.
 */
final readonly class BeginPasswordSetup
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private ExternalIdentityRepositoryInterface $externalIdentities,
        private StartOidcLogin $startOidcLogin,
    ) {
    }

    /**
     * @throws UserNotFoundException             when the user does not exist
     * @throws UserCannotAuthenticateException   when the user is not allowed to authenticate
     * @throws PasswordAlreadySetException       when the account already has a local password
     * @throws ExternalIdentityNotFoundException when the account has no identity for that provider
     */
    public function execute(BeginPasswordSetupRequest $request): StartOidcLoginResult
    {
        $userId = UserId::fromString($request->userId);
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new UserNotFoundException('The user does not exist.');
        }

        if (!$user->canAuthenticate()) {
            throw new UserCannotAuthenticateException('The user is not allowed to authenticate.');
        }

        if ($this->credentials->findByUserId($userId) !== null) {
            throw new PasswordAlreadySetException('The account already has a local password.');
        }

        $providerId = ProviderId::fromString($request->providerId);
        $linked = false;

        foreach ($this->externalIdentities->findByUserId($userId) as $identity) {
            if ($identity->providerId()->equals($providerId)) {
                $linked = true;

                break;
            }
        }

        if (!$linked) {
            throw new ExternalIdentityNotFoundException('The account has no identity linked for that provider.');
        }

        return $this->startOidcLogin->execute(new StartOidcLoginRequest(
            $request->providerId,
            FlowPurpose::SetPassword,
            $userId->toString(),
        ));
    }
}
