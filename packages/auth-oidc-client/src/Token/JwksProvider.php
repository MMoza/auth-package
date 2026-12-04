<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Token;

use Firebase\JWT\JWK;
use Firebase\JWT\Key;
use PhpAuth\Oidc\Exception\DiscoveryException;
use PhpAuth\Oidc\Provider\DiscoveryDocument;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\SimpleCache\CacheInterface;
use Throwable;

/**
 * Fetches the JSON Web Key Set of a provider and turns it into verification
 * keys, restricted to the algorithms the client accepts.
 *
 * Only asymmetric algorithms are accepted: an ID Token signed with a shared
 * secret would let anyone who knows the client secret mint tokens.
 */
final readonly class JwksProvider
{
    public const array DEFAULT_ALGORITHMS = ['RS256', 'RS384', 'RS512', 'PS256', 'ES256', 'ES384', 'EdDSA'];

    /**
     * @param list<string> $allowedAlgorithms
     */
    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private ?CacheInterface $cache = null,
        private array $allowedAlgorithms = self::DEFAULT_ALGORITHMS,
        private int $ttlSeconds = 3600,
    ) {
    }

    /**
     * @return array<string, Key> verification keys indexed by key identifier
     */
    public function keys(DiscoveryDocument $document, bool $forceRefresh = false): array
    {
        $cacheKey = 'php-auth.oidc.jwks.' . hash('sha256', $document->jwksUri);
        $jwks = $forceRefresh ? null : $this->cached($cacheKey);

        if ($jwks === null) {
            $jwks = $this->fetch($document->jwksUri);

            if ($this->cache !== null) {
                $this->cache->set($cacheKey, $jwks, $this->ttlSeconds);
            }
        }

        return $this->toKeys($jwks, $document);
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function cached(string $cacheKey): ?array
    {
        if ($this->cache === null) {
            return null;
        }

        $cached = $this->cache->get($cacheKey);

        return is_array($cached) ? $cached : null;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function fetch(string $url): array
    {
        $request = $this->requestFactory->createRequest('GET', $url)->withHeader('Accept', 'application/json');

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new DiscoveryException('The key set could not be fetched.', 0, $exception);
        }

        if ($response->getStatusCode() !== 200) {
            throw new DiscoveryException('The key set could not be fetched.');
        }

        $jwks = json_decode((string) $response->getBody(), true);

        if (!is_array($jwks) || !isset($jwks['keys']) || !is_array($jwks['keys'])) {
            throw new DiscoveryException('The key set is not a valid JWK Set.');
        }

        return $jwks;
    }

    /**
     * @param array<array-key, mixed> $jwks
     *
     * @return array<string, Key>
     */
    private function toKeys(array $jwks, DiscoveryDocument $document): array
    {
        $accepted = $this->allowedAlgorithms;

        if ($document->idTokenSigningAlgorithms !== []) {
            $accepted = array_values(array_intersect($accepted, $document->idTokenSigningAlgorithms));
        }

        $filtered = [];
        $keys = $jwks['keys'] ?? null;

        if (!is_array($keys)) {
            return [];
        }

        foreach ($keys as $jwk) {
            if (!is_array($jwk)) {
                continue;
            }

            $key = $this->acceptable($jwk, $accepted);

            if ($key !== null) {
                $filtered[] = $key;
            }
        }

        if ($filtered === []) {
            return [];
        }

        try {
            /** @var array<string, Key> $keys */
            $keys = JWK::parseKeySet(['keys' => $filtered]);
        } catch (Throwable) {
            return [];
        }

        return $keys;
    }

    /**
     * @param array<array-key, mixed> $jwk
     * @param list<string> $accepted
     *
     * @return array<array-key, mixed>|null
     */
    private function acceptable(array $jwk, array $accepted): ?array
    {
        if (!isset($jwk['kid']) || !is_string($jwk['kid']) || $jwk['kid'] === '') {
            return null;
        }

        $use = $jwk['use'] ?? 'sig';

        if ($use !== 'sig') {
            return null;
        }

        $algorithm = is_string($jwk['alg'] ?? null) ? $jwk['alg'] : $this->inferAlgorithm($jwk);

        if ($algorithm === null || !in_array($algorithm, $accepted, true)) {
            return null;
        }

        $jwk['alg'] = $algorithm;

        return $jwk;
    }

    /**
     * @param array<array-key, mixed> $jwk
     */
    private function inferAlgorithm(array $jwk): ?string
    {
        return match ($jwk['kty'] ?? null) {
            'RSA' => 'RS256',
            'EC' => match ($jwk['crv'] ?? null) {
                'P-256' => 'ES256',
                'P-384' => 'ES384',
                default => null,
            },
            'OKP' => $jwk['crv'] === 'Ed25519' ? 'EdDSA' : null,
            default => null,
        };
    }
}
