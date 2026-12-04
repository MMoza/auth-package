<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

/**
 * Hash of a local password, as produced by a password hasher.
 *
 * The plain password never reaches this object. The algorithm is not validated
 * here: that is the responsibility of the hasher, which also decides when a
 * hash needs to be recomputed.
 */
final readonly class HashedPassword
{
    public const int MAX_LENGTH = 255;

    private const string CONTROL_CHARACTERS = '/[\x00-\x1F\x7F]/';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if ($value === '' || strlen($value) > self::MAX_LENGTH) {
            throw new InvalidPasswordHashException('The password hash must not be empty and must not exceed 255 characters.');
        }

        if (preg_match(self::CONTROL_CHARACTERS, $value) === 1) {
            throw new InvalidPasswordHashException('The password hash must not contain control characters.');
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
