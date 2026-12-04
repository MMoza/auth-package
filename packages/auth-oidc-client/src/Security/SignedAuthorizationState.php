<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Security;

use DateTimeImmutable;
use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\InvalidProviderIdException;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;

/**
 * Signs and verifies the authorization state with HMAC-SHA256.
 *
 * The value is safe to put in a cookie: nobody can forge it without the secret,
 * and it expires on its own (ADR 0018).
 */
final readonly class SignedAuthorizationState
{
    private const int MINIMUM_SECRET_BYTES = 32;

    private const string ALGORITHM = 'sha256';

    public function __construct(private string $secret)
    {
        if (strlen($secret) < self::MINIMUM_SECRET_BYTES) {
            throw new ProviderConfigurationException('The authorization state secret must have at least 32 bytes.');
        }
    }

    public function encode(AuthorizationState $state): string
    {
        $payload = json_encode($state->toArray());

        if ($payload === false) {
            throw new InvalidAuthorizationStateException('The authorization state could not be encoded.');
        }

        $encoded = $this->base64Url($payload);

        return $encoded . '.' . $this->base64Url(hash_hmac(self::ALGORITHM, $encoded, $this->secret, true));
    }

    /**
     * Tells whether the flow links an identity to an existing account, instead
     * of authenticating.
     *
     * @throws InvalidAuthorizationStateException when the value is not a valid state for this provider
     */
    public function isLinkingFlow(string $value, ProviderId $providerId, DateTimeImmutable $now): bool
    {
        return $this->decode($value, $providerId, $now)->linkUserId !== null;
    }

    /**
     * @throws InvalidAuthorizationStateException when the value is malformed, forged, expired or for another provider
     */
    public function decode(string $value, ProviderId $providerId, DateTimeImmutable $now): AuthorizationState
    {
        $parts = explode('.', $value);

        if (count($parts) !== 2) {
            throw new InvalidAuthorizationStateException('The authorization state is malformed.');
        }

        [$encoded, $signature] = $parts;
        $expected = $this->base64Url(hash_hmac(self::ALGORITHM, $encoded, $this->secret, true));

        if (!hash_equals($expected, $signature)) {
            throw new InvalidAuthorizationStateException('The authorization state signature is not valid.');
        }

        $payload = base64_decode(strtr($encoded, '-_', '+/'), true);

        if ($payload === false) {
            throw new InvalidAuthorizationStateException('The authorization state is malformed.');
        }

        $data = json_decode($payload, true);

        if (!is_array($data)) {
            throw new InvalidAuthorizationStateException('The authorization state is malformed.');
        }

        $values = [];

        foreach ($data as $key => $item) {
            if (!is_string($key) || !is_string($item)) {
                throw new InvalidAuthorizationStateException('The authorization state is malformed.');
            }

            $values[$key] = $item;
        }

        if (($values['provider'] ?? null) !== $providerId->toString()) {
            throw new InvalidAuthorizationStateException('The authorization state belongs to another provider.');
        }

        try {
            return AuthorizationState::reconstitute($providerId, $values, $now);
        } catch (InvalidArgumentException | InvalidProviderIdException $exception) {
            throw new InvalidAuthorizationStateException('The authorization state is not valid.', 0, $exception);
        }
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
