<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\StartOidcLogin;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\AuthorizationState;
use PhpAuth\Oidc\Security\Pkce;
use PhpAuth\Oidc\Security\SignedAuthorizationState;

/**
 * Starts an authorization code flow with PKCE.
 *
 * The result carries the URL to redirect the browser to, and the signed state
 * that the application must transport until the callback (ADR 0018).
 */
final readonly class StartOidcLogin
{
    public function __construct(
        private ProviderRegistry $providers,
        private DiscoveryClient $discovery,
        private SignedAuthorizationState $stateSigner,
        private ClockInterface $clock,
        private int $stateTtlSeconds = 600,
    ) {
    }

    public function execute(StartOidcLoginRequest $request): StartOidcLoginResult
    {
        $provider = $this->providers->get(ProviderId::fromString($request->providerId));
        $document = $this->discovery->documentFor($provider);
        $accountUserId = $request->accountUserId === null ? null : UserId::fromString($request->accountUserId);
        $state = AuthorizationState::create(
            $provider->id,
            $this->clock->now(),
            $this->stateTtlSeconds,
            $request->purpose,
            $accountUserId,
        );

        $parameters = [
            'response_type' => 'code',
            'client_id' => $provider->clientId,
            'redirect_uri' => $provider->redirectUri,
            'scope' => implode(' ', $provider->scopes),
            'state' => $state->state,
            'nonce' => $state->nonce,
            'code_challenge' => Pkce::challenge($state->codeVerifier),
            'code_challenge_method' => 'S256',
        ];

        if ($request->purpose->requiresFreshProviderAuthentication()) {
            // The provider must authenticate the user again, because this flow
            // grants a new way to access the account (ADR 0019). max_age alone
            // is not enough: some providers re-authenticate silently when the
            // session is fresh, so prompt=login is sent as well.
            $parameters['max_age'] = '0';
            $parameters['prompt'] = 'login';
        }

        $separator = str_contains($document->authorizationEndpoint, '?') ? '&' : '?';

        return new StartOidcLoginResult(
            $document->authorizationEndpoint . $separator . http_build_query($parameters),
            $this->stateSigner->encode($state),
        );
    }
}
