<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Token;

use DateTimeImmutable;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Oidc\Exception\IdTokenValidationException;
use PhpAuth\Oidc\Provider\DiscoveryDocument;
use PhpAuth\Oidc\Provider\OidcProvider;
use Throwable;

/**
 * Validates an ID Token against the OpenID Connect rules and the provider
 * configuration.
 *
 * The signature is verified with the keys of the provider. Everything else is
 * checked here, explicitly: the algorithm, the issuer, the audience, the
 * authorized party, the nonce, the times and the access token hash.
 */
final readonly class IdTokenValidator
{
    private const array HASH_BY_ALGORITHM = [
        'RS256' => 'sha256',
        'PS256' => 'sha256',
        'ES256' => 'sha256',
        'RS384' => 'sha384',
        'ES384' => 'sha384',
        'RS512' => 'sha512',
        'EdDSA' => 'sha512',
    ];

    public function __construct(
        private JwksProvider $keys,
        private ClockInterface $clock,
        private int $leewaySeconds = 60,
    ) {
    }

    public function validate(
        string $idToken,
        OidcProvider $provider,
        DiscoveryDocument $document,
        string $expectedNonce,
        string $accessToken,
    ): IdTokenClaims {
        $header = $this->header($idToken);
        $algorithm = $header['alg'] ?? null;
        $keyId = $header['kid'] ?? null;

        if (!is_string($algorithm) || $algorithm === '') {
            throw new IdTokenValidationException('The ID Token header has no algorithm.');
        }

        if (!is_string($keyId) || $keyId === '') {
            throw new IdTokenValidationException('The ID Token header has no key identifier.');
        }

        $type = $header['typ'] ?? 'JWT';

        if (!is_string($type) || strtoupper($type) !== 'JWT') {
            throw new IdTokenValidationException('The token is not an ID Token.');
        }

        $key = $this->keys->keys($document)[$keyId] ?? null;

        if ($key === null) {
            // The provider may have rotated its keys: fetch them again once.
            $key = $this->keys->keys($document, true)[$keyId] ?? null;
        }

        if ($key === null) {
            throw new IdTokenValidationException('The ID Token was signed with an unknown key.');
        }

        if ($key->getAlgorithm() !== $algorithm) {
            throw new IdTokenValidationException('The ID Token algorithm does not match the signing key.');
        }

        return $this->claims(
            $this->decode($idToken, $key),
            $provider,
            $document,
            $expectedNonce,
            $accessToken,
            $algorithm,
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    private function header(string $idToken): array
    {
        $segments = explode('.', $idToken);

        if (count($segments) !== 3) {
            throw new IdTokenValidationException('The ID Token is not a compact JWS.');
        }

        $decoded = base64_decode(strtr($segments[0], '-_', '+/'), true);

        if ($decoded === false) {
            throw new IdTokenValidationException('The ID Token header is not valid base64url.');
        }

        $header = json_decode($decoded, true);

        if (!is_array($header)) {
            throw new IdTokenValidationException('The ID Token header is not a JSON object.');
        }

        return $header;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decode(string $idToken, Key $key): array
    {
        $previousTimestamp = JWT::$timestamp;
        $previousLeeway = JWT::$leeway;

        // The library reads the current time from static properties, so they
        // are set from the injected clock and restored afterwards.
        JWT::$timestamp = $this->clock->now()->getTimestamp();
        JWT::$leeway = $this->leewaySeconds;

        try {
            return get_object_vars(JWT::decode($idToken, $key));
        } catch (Throwable $exception) {
            throw new IdTokenValidationException('The ID Token signature or format is not valid.', 0, $exception);
        } finally {
            JWT::$timestamp = $previousTimestamp;
            JWT::$leeway = $previousLeeway;
        }
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    private function claims(
        array $payload,
        OidcProvider $provider,
        DiscoveryDocument $document,
        string $expectedNonce,
        string $accessToken,
        string $algorithm,
    ): IdTokenClaims {
        $issuer = $this->string($payload, 'iss');

        if (
            rtrim($issuer, '/') !== $provider->normalizedIssuer()
            || rtrim($document->issuer, '/') !== $provider->normalizedIssuer()
        ) {
            throw new IdTokenValidationException('The ID Token was issued by another issuer.');
        }

        $subject = $this->string($payload, 'sub');

        if ($subject === '') {
            throw new IdTokenValidationException('The ID Token has no subject.');
        }

        $audiences = $this->audiences($payload);

        if (!in_array($provider->clientId, $audiences, true)) {
            throw new IdTokenValidationException('The ID Token audience does not include this client.');
        }

        $authorizedParty = null;

        if (count($audiences) > 1) {
            $authorizedParty = $this->string($payload, 'azp');

            if ($authorizedParty !== $provider->clientId) {
                throw new IdTokenValidationException('The ID Token authorized party is not this client.');
            }
        }

        $now = $this->clock->now()->getTimestamp();
        $expiresAt = $this->timestamp($payload, 'exp');
        $issuedAt = $this->timestamp($payload, 'iat');
        $notBefore = isset($payload['nbf']) ? $this->timestamp($payload, 'nbf') : null;

        if ($now >= $expiresAt + $this->leewaySeconds) {
            throw new IdTokenValidationException('The ID Token has expired.');
        }

        if ($now < $issuedAt - $this->leewaySeconds) {
            throw new IdTokenValidationException('The ID Token was issued in the future.');
        }

        if ($notBefore !== null && $now < $notBefore - $this->leewaySeconds) {
            throw new IdTokenValidationException('The ID Token is not valid yet.');
        }

        if (!hash_equals($expectedNonce, $this->string($payload, 'nonce'))) {
            throw new IdTokenValidationException('The ID Token nonce does not match the authorization request.');
        }

        if (isset($payload['at_hash'])) {
            $this->verifyAccessTokenHash($this->string($payload, 'at_hash'), $accessToken, $algorithm);
        }

        $email = isset($payload['email']) && is_string($payload['email']) ? $payload['email'] : null;
        $authenticatedAt = isset($payload['auth_time']) ? $this->timestamp($payload, 'auth_time') : null;

        return new IdTokenClaims(
            $issuer,
            $this->subject($subject),
            $audiences,
            $authorizedParty,
            $this->dateTime($expiresAt),
            $this->dateTime($issuedAt),
            $notBefore === null ? null : $this->dateTime($notBefore),
            $authenticatedAt === null ? null : $this->dateTime($authenticatedAt),
            $email,
            ($payload['email_verified'] ?? false) === true,
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return list<string>
     */
    private function audiences(array $payload): array
    {
        $audience = $payload['aud'] ?? null;

        if (is_string($audience) && $audience !== '') {
            return [$audience];
        }

        if (!is_array($audience) || $audience === []) {
            throw new IdTokenValidationException('The ID Token has no audience.');
        }

        $audiences = [];

        foreach ($audience as $value) {
            if (!is_string($value) || $value === '') {
                throw new IdTokenValidationException('The ID Token audience is not valid.');
            }

            $audiences[] = $value;
        }

        return $audiences;
    }

    private function verifyAccessTokenHash(string $expected, string $accessToken, string $algorithm): void
    {
        $hash = self::HASH_BY_ALGORITHM[$algorithm] ?? null;

        if ($hash === null) {
            throw new IdTokenValidationException('The ID Token algorithm does not support an access token hash.');
        }

        $digest = hash($hash, $accessToken, true);
        $leftHalf = substr($digest, 0, intdiv(strlen($digest), 2));
        $computed = rtrim(strtr(base64_encode($leftHalf), '+/', '-_'), '=');

        if (!hash_equals($computed, $expected)) {
            throw new IdTokenValidationException('The ID Token access token hash does not match.');
        }
    }

    private function subject(string $subject): ExternalSubject
    {
        try {
            return ExternalSubject::fromString($subject);
        } catch (Throwable $exception) {
            throw new IdTokenValidationException('The ID Token subject is not valid.', 0, $exception);
        }
    }

    private function dateTime(int $timestamp): DateTimeImmutable
    {
        $dateTime = DateTimeImmutable::createFromFormat('U', (string) $timestamp);

        if ($dateTime === false) {
            throw new IdTokenValidationException('The ID Token time claims are not valid.');
        }

        return $dateTime;
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    private function string(array $payload, string $claim): string
    {
        $value = $payload[$claim] ?? null;

        if (!is_string($value)) {
            throw new IdTokenValidationException(sprintf('The ID Token has no valid "%s" claim.', $claim));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    private function timestamp(array $payload, string $claim): int
    {
        $value = $payload[$claim] ?? null;

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^[0-9]{1,19}\z/', $value) === 1) {
            return (int) $value;
        }

        throw new IdTokenValidationException(sprintf('The ID Token has no valid "%s" claim.', $claim));
    }
}
