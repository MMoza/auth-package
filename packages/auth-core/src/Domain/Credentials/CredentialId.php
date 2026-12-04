<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

use PhpAuth\Core\Domain\Shared\UuidV7;

/**
 * Identifier of a local credential.
 */
final readonly class CredentialId
{
    private function __construct(private UuidV7 $uuid)
    {
    }

    public static function fromString(string $value): self
    {
        return new self(UuidV7::fromString($value));
    }

    public function toString(): string
    {
        return $this->uuid->toString();
    }

    public function equals(self $other): bool
    {
        return $this->uuid->equals($other->uuid);
    }
}
