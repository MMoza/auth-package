<?php

declare(strict_types=1);

namespace PhpAuth\Oidc;

use PhpAuth\Core\Auth;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\OidcProvider;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\JwksProvider;
use PhpAuth\Oidc\Token\TokenEndpointClient;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Builds an OidcClient with the HTTP and caching collaborators of the
 * application (ADR 0020).
 */
final class OidcClientFactory
{
    /**
     * @param iterable<OidcProvider> $providers
     */
    public static function create(
        Auth $auth,
        ClientInterface $httpClient,
        RequestFactoryInterface $requestFactory,
        StreamFactoryInterface $streamFactory,
        string $stateSecret,
        iterable $providers,
        ?CacheInterface $cache = null,
    ): OidcClient {
        return new OidcClient(
            auth: $auth,
            providers: new ProviderRegistry($providers),
            discovery: new DiscoveryClient($httpClient, $requestFactory, $cache),
            tokenEndpoint: new TokenEndpointClient($httpClient, $requestFactory, $streamFactory),
            idTokenValidator: new IdTokenValidator(
                new JwksProvider($httpClient, $requestFactory, $cache),
                $auth->clock,
            ),
            stateSigner: new SignedAuthorizationState($stateSecret),
            proofs: new SignedPasswordSetupProof($stateSecret),
        );
    }
}
