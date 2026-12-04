<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Token;

use PhpAuth\Oidc\Exception\TokenExchangeException;
use PhpAuth\Oidc\Provider\DiscoveryDocument;
use PhpAuth\Oidc\Provider\OidcProvider;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Exchanges an authorization code for tokens at the token endpoint.
 *
 * Confidential clients authenticate with HTTP Basic. Public clients send only
 * the client identifier and rely on PKCE.
 */
final readonly class TokenEndpointClient
{
    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function exchange(
        OidcProvider $provider,
        DiscoveryDocument $document,
        string $code,
        string $codeVerifier,
    ): TokenResponse {
        $body = http_build_query([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $provider->redirectUri,
            'client_id' => $provider->clientId,
            'code_verifier' => $codeVerifier,
        ]);

        $request = $this->requestFactory->createRequest('POST', $document->tokenEndpoint)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streamFactory->createStream($body));

        if ($provider->clientSecret !== null) {
            $credentials = rawurlencode($provider->clientId) . ':' . rawurlencode($provider->clientSecret);
            $request = $request->withHeader('Authorization', 'Basic ' . base64_encode($credentials));
        }

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new TokenExchangeException('The token endpoint could not be reached.', 0, $exception);
        }

        $data = json_decode((string) $response->getBody(), true);

        if ($response->getStatusCode() !== 200 || !is_array($data)) {
            $error = is_array($data) && is_string($data['error'] ?? null) ? $data['error'] : 'invalid_response';

            throw new TokenExchangeException(sprintf('The token endpoint rejected the code: %s.', $error));
        }

        $accessToken = $data['access_token'] ?? null;
        $idToken = $data['id_token'] ?? null;
        $tokenType = $data['token_type'] ?? null;

        if (!is_string($accessToken) || $accessToken === '' || !is_string($idToken) || $idToken === '') {
            throw new TokenExchangeException('The token endpoint did not return an access token and an ID Token.');
        }

        if (!is_string($tokenType) || strtolower($tokenType) !== 'bearer') {
            throw new TokenExchangeException('The token endpoint did not return a Bearer token.');
        }

        return new TokenResponse($accessToken, $idToken, $tokenType);
    }
}
