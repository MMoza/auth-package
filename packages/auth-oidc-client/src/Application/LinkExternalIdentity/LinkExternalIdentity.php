<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\LinkExternalIdentity;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\ExternalIdentityAlreadyLinkedException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\TokenEndpointClient;

/**
 * Completes a linking flow: validates the callback and links the external
 * identity to the account that started it.
 *
 * The account to link is taken from the signed state and must match the
 * authenticated user (ADR 0016).
 */
final readonly class LinkExternalIdentity
{
    public function __construct(
        private ProviderRegistry $providers,
        private DiscoveryClient $discovery,
        private SignedAuthorizationState $stateSigner,
        private TokenEndpointClient $tokenEndpoint,
        private IdTokenValidator $idTokenValidator,
        private ExternalIdentityRepositoryInterface $externalIdentities,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws InvalidAuthorizationStateException     when the flow is not a linking flow for this user
     * @throws ExternalIdentityAlreadyLinkedException when the identity belongs to another account
     */
    public function execute(LinkExternalIdentityRequest $request): void
    {
        $provider = $this->providers->get(ProviderId::fromString($request->providerId));
        $now = $this->clock->now();
        $state = $this->stateSigner->decode($request->stateCookieValue, $provider->id, $now);

        if ($state->purpose !== FlowPurpose::Link || $state->accountUserId === null) {
            throw new InvalidAuthorizationStateException('The authorization state does not belong to a linking flow.');
        }

        if (!hash_equals($state->accountUserId->toString(), $request->authenticatedUserId)) {
            throw new InvalidAuthorizationStateException('The linking flow belongs to another user.');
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

        $userId = $state->accountUserId;
        $existing = $this->externalIdentities->findByProviderAndSubject($provider->id, $claims->subject);

        if ($existing !== null) {
            if (!$existing->belongsTo($userId)) {
                throw new ExternalIdentityAlreadyLinkedException(
                    'The external identity is already linked to another account.',
                );
            }

            return;
        }

        try {
            $this->externalIdentities->add(ExternalIdentity::link($userId, $provider->id, $claims->subject, $now));
        } catch (DuplicateExternalIdentityException $exception) {
            // Another callback linked the same identity while this one was running.
            $current = $this->externalIdentities->findByProviderAndSubject($provider->id, $claims->subject);

            if ($current === null || !$current->belongsTo($userId)) {
                throw new ExternalIdentityAlreadyLinkedException(
                    'The external identity is already linked to another account.',
                    0,
                    $exception,
                );
            }
        }
    }
}
