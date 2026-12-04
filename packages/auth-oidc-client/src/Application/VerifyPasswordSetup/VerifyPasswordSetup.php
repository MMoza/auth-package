<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\VerifyPasswordSetup;

use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\FreshAuthenticationRequiredException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\TokenEndpointClient;

/**
 * Completes the step-up of a password setup flow.
 *
 * It validates the callback, checks that the provider authenticated the
 * identity already linked to the account, and returns a short lived proof. The
 * application asks for the new password afterwards and passes the proof to
 * SetLocalPassword, so the password is never kept across the redirect
 * (ADR 0019).
 */
final readonly class VerifyPasswordSetup
{
    public function __construct(
        private ProviderRegistry $providers,
        private DiscoveryClient $discovery,
        private SignedAuthorizationState $stateSigner,
        private TokenEndpointClient $tokenEndpoint,
        private IdTokenValidator $idTokenValidator,
        private UserRepositoryInterface $users,
        private ExternalIdentityRepositoryInterface $externalIdentities,
        private SignedPasswordSetupProof $proofs,
        private ClockInterface $clock,
        private int $maxAuthenticationAgeSeconds = 300,
    ) {
    }

    /**
     * @return string the proof that allows the account to set a local password
     *
     * @throws InvalidAuthorizationStateException   when the flow is not a password setup flow for this user
     * @throws FreshAuthenticationRequiredException when the provider authentication is too old
     * @throws ExternalIdentityNotFoundException    when the provider identity is not linked to the account
     * @throws UserNotFoundException                when the user does not exist
     * @throws UserCannotAuthenticateException      when the user is not allowed to authenticate
     */
    public function execute(VerifyPasswordSetupRequest $request): string
    {
        $provider = $this->providers->get(ProviderId::fromString($request->providerId));
        $now = $this->clock->now();
        $state = $this->stateSigner->decode($request->stateCookieValue, $provider->id, $now);

        if ($state->purpose !== FlowPurpose::SetPassword || $state->accountUserId === null) {
            throw new InvalidAuthorizationStateException(
                'The authorization state does not belong to a password setup flow.',
            );
        }

        if (!hash_equals($state->accountUserId->toString(), $request->authenticatedUserId)) {
            throw new InvalidAuthorizationStateException('The password setup flow belongs to another user.');
        }

        if (!hash_equals($state->state, $request->state)) {
            throw new InvalidAuthorizationStateException('The authorization state does not match the callback.');
        }

        $document = $this->discovery->documentFor($provider);
        $tokens = $this->tokenEndpoint->exchange($provider, $document, $request->code, $state->codeVerifier);
        $claims = $this->idTokenValidator->validate(
            $tokens->idToken,
            $provider,
            $document,
            $state->nonce,
            $tokens->accessToken,
        );

        if (
            $claims->authenticatedAt !== null
            && $claims->authenticatedAt->getTimestamp() + $this->maxAuthenticationAgeSeconds < $now->getTimestamp()
        ) {
            throw new FreshAuthenticationRequiredException(
                'The provider authentication is too old to set a password.',
            );
        }

        $userId = $state->accountUserId;
        $identity = $this->externalIdentities->findByProviderAndSubject($provider->id, $claims->subject);

        if ($identity === null || !$identity->belongsTo($userId)) {
            throw new ExternalIdentityNotFoundException('The provider identity is not linked to this account.');
        }

        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new UserNotFoundException('The user does not exist.');
        }

        if (!$user->canAuthenticate()) {
            throw new UserCannotAuthenticateException('The user is not allowed to authenticate.');
        }

        return $this->proofs->issue($userId, $now);
    }
}
