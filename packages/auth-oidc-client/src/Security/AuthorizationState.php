<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Security;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Data of an authorization request that must survive until the callback:
 * the provider, the CSRF state, the nonce and the PKCE verifier.
 *
 * When the flow links an identity to an existing account, it also carries the
 * local user, so that the callback cannot link anything to another account.
 *
 * It is carried by the application in a signed cookie (ADR 0018).
 */
final readonly class AuthorizationState
{
    private function __construct(
        public ProviderId $providerId,
        public string $state,
        public string $nonce,
        public string $codeVerifier,
        public DateTimeImmutable $issuedAt,
        public DateTimeImmutable $expiresAt,
        public ?UserId $linkUserId,
    ) {
    }

    public static function create(
        ProviderId $providerId,
        DateTimeImmutable $now,
        int $ttlSeconds,
        ?UserId $linkUserId = null,
    ): self {
        if ($ttlSeconds < 1) {
            throw new InvalidArgumentException('The authorization state must live at least one second.');
        }

        return new self(
            $providerId,
            Pkce::generateVerifier(),
            Pkce::generateVerifier(),
            Pkce::generateVerifier(),
            $now,
            $now->add(new DateInterval('PT' . $ttlSeconds . 'S')),
            $linkUserId,
        );
    }

    /**
     * @param array<string, string> $values
     */
    public static function reconstitute(ProviderId $providerId, array $values, DateTimeImmutable $now): self
    {
        $issuedAt = self::timestamp($values, 'iat');
        $expiresAt = self::timestamp($values, 'exp');

        if ($expiresAt <= $issuedAt) {
            throw new InvalidArgumentException('The authorization state expires before it was issued.');
        }

        if ($now >= $expiresAt) {
            throw new InvalidArgumentException('The authorization state has expired.');
        }

        $link = $values['link'] ?? '';

        return new self(
            $providerId,
            self::token($values, 'state'),
            self::token($values, 'nonce'),
            self::token($values, 'verifier'),
            $issuedAt,
            $expiresAt,
            $link === '' ? null : UserId::fromString($link),
        );
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'provider' => $this->providerId->toString(),
            'state' => $this->state,
            'nonce' => $this->nonce,
            'verifier' => $this->codeVerifier,
            'iat' => (string) $this->issuedAt->getTimestamp(),
            'exp' => (string) $this->expiresAt->getTimestamp(),
            'link' => $this->linkUserId?->toString() ?? '',
        ];
    }

    /**
     * @param array<string, string> $values
     */
    private static function token(array $values, string $key): string
    {
        $value = $values[$key] ?? '';

        if (preg_match('/^[A-Za-z0-9_-]{43}\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('The authorization state has no valid "%s".', $key));
        }

        return $value;
    }

    /**
     * @param array<string, string> $values
     */
    private static function timestamp(array $values, string $key): DateTimeImmutable
    {
        $value = $values[$key] ?? '';

        if (preg_match('/^[0-9]{1,19}\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('The authorization state has no valid "%s".', $key));
        }

        $dateTime = DateTimeImmutable::createFromFormat('U', $value);

        if ($dateTime === false) {
            throw new InvalidArgumentException(sprintf('The authorization state has no valid "%s".', $key));
        }

        return $dateTime;
    }
}
