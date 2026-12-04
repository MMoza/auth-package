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
        $linkUserId = $request->linkUserId === null ? null : UserId::fromString($request->linkUserId);
        $state = AuthorizationState::create($provider->id, $this->clock->now(), $this->stateTtlSeconds, $linkUserId);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $provider->clientId,
            'redirect_uri' => $provider->redirectUri,
            'scope' => implode(' ', $provider->scopes),
            'state' => $state->state,
            'nonce' => $state->nonce,
            'code_challenge' => Pkce::challenge($state->codeVerifier),
            'code_challenge_method' => 'S256',
        ]);

        $separator = str_contains($document->authorizationEndpoint, '?') ? '&' : '?';

        return new StartOidcLoginResult(
            $document->authorizationEndpoint . $separator . $query,
            $this->stateSigner->encode($state),
        );
    }
}
