<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Security;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Data of an authorization request that must survive until the callback: the
 * provider, the purpose, the account the flow is bound to, the CSRF state, the
 * nonce and the PKCE verifier.
 *
 * It is carried by the application in a signed cookie (ADR 0018).
 */
final readonly class AuthorizationState
{
    private function __construct(
        public ProviderId $providerId,
        public FlowPurpose $purpose,
        public ?UserId $accountUserId,
        public string $state,
        public string $nonce,
        public string $codeVerifier,
        public DateTimeImmutable $issuedAt,
        public DateTimeImmutable $expiresAt,
    ) {
    }

    public static function create(
        ProviderId $providerId,
        DateTimeImmutable $now,
        int $ttlSeconds,
        FlowPurpose $purpose = FlowPurpose::Authenticate,
        ?UserId $accountUserId = null,
    ): self {
        if ($ttlSeconds < 1) {
            throw new InvalidArgumentException('The authorization state must live at least one second.');
        }

        self::assertConsistent($purpose, $accountUserId);

        return new self(
            $providerId,
            $purpose,
            $accountUserId,
            Pkce::generateVerifier(),
            Pkce::generateVerifier(),
            Pkce::generateVerifier(),
            $now,
            $now->add(new DateInterval('PT' . $ttlSeconds . 'S')),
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

        $purpose = FlowPurpose::tryFrom($values['purpose'] ?? '')
            ?? throw new InvalidArgumentException('The authorization state has no valid purpose.');

        $account = $values['account'] ?? '';
        $accountUserId = $account === '' ? null : UserId::fromString($account);

        self::assertConsistent($purpose, $accountUserId);

        return new self(
            $providerId,
            $purpose,
            $accountUserId,
            self::token($values, 'state'),
            self::token($values, 'nonce'),
            self::token($values, 'verifier'),
            $issuedAt,
            $expiresAt,
        );
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'provider' => $this->providerId->toString(),
            'purpose' => $this->purpose->value,
            'account' => $this->accountUserId?->toString() ?? '',
            'state' => $this->state,
            'nonce' => $this->nonce,
            'verifier' => $this->codeVerifier,
            'iat' => (string) $this->issuedAt->getTimestamp(),
            'exp' => (string) $this->expiresAt->getTimestamp(),
        ];
    }

    private static function assertConsistent(FlowPurpose $purpose, ?UserId $accountUserId): void
    {
        if ($purpose->requiresAccount() && $accountUserId === null) {
            throw new InvalidArgumentException('The flow must be bound to an account.');
        }

        if (!$purpose->requiresAccount() && $accountUserId !== null) {
            throw new InvalidArgumentException('An authentication flow is not bound to an account.');
        }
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
