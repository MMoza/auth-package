<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\BeginExternalIdentityLink;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginResult;
use PhpAuth\Oidc\Exception\LocalPasswordRequiredException;
use PhpAuth\Oidc\Security\FlowPurpose;

/**
 * Starts a flow that links an external identity to the authenticated account.
 *
 * The current password is required, so that a stolen session cannot add a
 * permanent way in (ADR 0016). The local user travels inside the signed state.
 */
final readonly class BeginExternalIdentityLink
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private PasswordHasherInterface $passwordHasher,
        private StartOidcLogin $startOidcLogin,
    ) {
    }

    /**
     * @throws UserNotFoundException            when the user does not exist
     * @throws UserCannotAuthenticateException  when the user is not allowed to authenticate
     * @throws LocalPasswordRequiredException   when the account has no local password
     * @throws InvalidCredentialsException      when the current password is not valid
     */
    public function execute(BeginExternalIdentityLinkRequest $request): StartOidcLoginResult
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
                'The account has no local password, so identities cannot be linked.',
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

        return $this->startOidcLogin->execute(new StartOidcLoginRequest(
            $request->providerId,
            FlowPurpose::Link,
            $userId->toString(),
        ));
    }
}
