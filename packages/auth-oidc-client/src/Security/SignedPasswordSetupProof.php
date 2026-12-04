<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Security;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Exception\InvalidPasswordSetupProofException;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;

/**
 * Short lived proof that the account may set a local password, issued after a
 * fresh authentication at the provider (ADR 0019).
 *
 * It is signed with the application secret, so the application can keep it in a
 * form field without holding the password anywhere.
 */
final readonly class SignedPasswordSetupProof
{
    private const int MINIMUM_SECRET_BYTES = 32;

    private const string ALGORITHM = 'sha256';

    public function __construct(
        private string $secret,
        private int $ttlSeconds = 300,
    ) {
        if (strlen($secret) < self::MINIMUM_SECRET_BYTES) {
            throw new ProviderConfigurationException('The password setup proof secret must have at least 32 bytes.');
        }

        if ($ttlSeconds < 1) {
            throw new ProviderConfigurationException('The password setup proof must live at least one second.');
        }
    }

    public function issue(UserId $userId, DateTimeImmutable $now): string
    {
        $payload = json_encode([
            'account' => $userId->toString(),
            'exp' => (string) ($now->getTimestamp() + $this->ttlSeconds),
        ]);

        if ($payload === false) {
            throw new InvalidPasswordSetupProofException('The password setup proof could not be encoded.');
        }

        $encoded = $this->base64Url($payload);

        return $encoded . '.' . $this->base64Url(hash_hmac(self::ALGORITHM, $encoded, $this->secret, true));
    }

    /**
     * @throws InvalidPasswordSetupProofException when the proof is not valid for this account at this instant
     */
    public function verify(string $proof, UserId $userId, DateTimeImmutable $now): void
    {
        $parts = explode('.', $proof);

        if (count($parts) !== 2) {
            throw new InvalidPasswordSetupProofException('The password setup proof is malformed.');
        }

        [$encoded, $signature] = $parts;
        $expected = $this->base64Url(hash_hmac(self::ALGORITHM, $encoded, $this->secret, true));

        if (!hash_equals($expected, $signature)) {
            throw new InvalidPasswordSetupProofException('The password setup proof signature is not valid.');
        }

        $payload = base64_decode(strtr($encoded, '-_', '+/'), true);

        if ($payload === false) {
            throw new InvalidPasswordSetupProofException('The password setup proof is malformed.');
        }

        $data = json_decode($payload, true);

        if (!is_array($data) || !is_string($data['account'] ?? null) || !is_string($data['exp'] ?? null)) {
            throw new InvalidPasswordSetupProofException('The password setup proof is malformed.');
        }

        if (!hash_equals($userId->toString(), $data['account'])) {
            throw new InvalidPasswordSetupProofException('The password setup proof belongs to another account.');
        }

        if (preg_match('/^[0-9]{1,19}\z/', $data['exp']) !== 1 || $now->getTimestamp() >= (int) $data['exp']) {
            throw new InvalidPasswordSetupProofException('The password setup proof has expired.');
        }
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
