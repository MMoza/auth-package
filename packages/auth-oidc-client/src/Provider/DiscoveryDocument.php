<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Provider;

use PhpAuth\Oidc\Exception\DiscoveryException;

/**
 * The subset of the OpenID Connect discovery document that the client uses.
 */
final readonly class DiscoveryDocument
{
    /**
     * @param list<string> $idTokenSigningAlgorithms
     */
    public function __construct(
        public string $issuer,
        public string $authorizationEndpoint,
        public string $tokenEndpoint,
        public string $jwksUri,
        public array $idTokenSigningAlgorithms,
    ) {
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data, OidcProvider $provider): self
    {
        $issuer = self::string($data, 'issuer');

        if (rtrim($issuer, '/') !== $provider->normalizedIssuer()) {
            throw new DiscoveryException('The discovery document belongs to a different issuer.');
        }

        $authorizationEndpoint = self::secureUrl($data, 'authorization_endpoint');
        $tokenEndpoint = self::secureUrl($data, 'token_endpoint');
        $jwksUri = self::secureUrl($data, 'jwks_uri');

        $algorithms = [];

        if (isset($data['id_token_signing_alg_values_supported'])) {
            if (!is_array($data['id_token_signing_alg_values_supported'])) {
                throw new DiscoveryException('"id_token_signing_alg_values_supported" must be a list of strings.');
            }

            foreach ($data['id_token_signing_alg_values_supported'] as $algorithm) {
                if (!is_string($algorithm)) {
                    throw new DiscoveryException('"id_token_signing_alg_values_supported" must be a list of strings.');
                }

                $algorithms[] = $algorithm;
            }
        }

        return new self($issuer, $authorizationEndpoint, $tokenEndpoint, $jwksUri, $algorithms);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'issuer' => $this->issuer,
            'authorization_endpoint' => $this->authorizationEndpoint,
            'token_endpoint' => $this->tokenEndpoint,
            'jwks_uri' => $this->jwksUri,
            'id_token_signing_alg_values_supported' => $this->idTokenSigningAlgorithms,
        ];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (!is_string($value) || $value === '') {
            throw new DiscoveryException(sprintf('The discovery document has no valid "%s".', $key));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function secureUrl(array $data, string $key): string
    {
        $value = self::string($data, $key);
        $parts = parse_url($value);

        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            throw new DiscoveryException(sprintf('The discovery document has no valid "%s".', $key));
        }

        $isSecure = $parts['scheme'] === 'https'
            || ($parts['scheme'] === 'http' && in_array($parts['host'], ['localhost', '127.0.0.1'], true));

        if (!$isSecure) {
            throw new DiscoveryException(sprintf('The "%s" of the discovery document must use HTTPS.', $key));
        }

        return $value;
    }
}
