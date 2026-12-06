<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

/**
 * Hash of an email verification token, as stored in persistence.
 *
 * The hash is the lowercase hexadecimal SHA-256 digest of the plain token.
 */
final readonly class HashedEmailVerificationToken
{
    private const string PATTERN = '/^[0-9a-f]{64}\z/';

    private function __construct(private string $value)
    {
    }

    public static function fromToken(EmailVerificationToken $token): self
    {
        return self::fromString(hash('sha256', $token->toString()));
    }

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidEmailVerificationTokenException('The email verification token hash is not valid.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return hash_equals($this->value, $other->value);
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '[redacted]'];
    }
}
