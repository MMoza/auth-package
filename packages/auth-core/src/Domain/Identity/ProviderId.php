<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

/**
 * Local identifier of an external identity provider, for example "google" or
 * "keycloak-acme". It is chosen by the application, not by the provider.
 */
final readonly class ProviderId
{
    private const string PATTERN = '/^[a-z0-9]([a-z0-9_-]{0,62}[a-z0-9])?\z/';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidProviderIdException(
                'The provider identifier must be 1 to 64 characters of lowercase letters, digits, hyphens and underscores.',
            );
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
