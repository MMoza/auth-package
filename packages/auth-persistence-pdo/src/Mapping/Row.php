<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Shared\InvalidUuidV7Exception;
use PhpAuth\Core\Domain\Shared\UuidV7;

/**
 * Typed access to the columns of a database row.
 *
 * Every accessor validates the type of the value, so a corrupted row fails
 * with a MappingException instead of reaching the domain as an invalid value.
 */
final readonly class Row
{
    /**
     * @param array<array-key, mixed> $values
     */
    public function __construct(private array $values)
    {
    }

    public function string(string $column): string
    {
        $value = $this->value($column);

        if (!is_string($value)) {
            throw new MappingException(sprintf('Column "%s" must be a string.', $column));
        }

        return $value;
    }

    public function nullableString(string $column): ?string
    {
        $value = $this->value($column);

        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new MappingException(sprintf('Column "%s" must be a string or null.', $column));
        }

        return $value;
    }

    /**
     * Returns the identifier stored in a BINARY(16) column, in canonical form.
     */
    public function uuid(string $column): string
    {
        $uuid = UuidCodec::fromBinary($this->string($column));

        try {
            UuidV7::fromString($uuid);
        } catch (InvalidUuidV7Exception $exception) {
            throw new MappingException(sprintf('Column "%s" does not contain a UUID v7.', $column), 0, $exception);
        }

        return $uuid;
    }

    public function dateTime(string $column): DateTimeImmutable
    {
        return DateTimeCodec::fromDatabase($this->string($column));
    }

    public function nullableDateTime(string $column): ?DateTimeImmutable
    {
        $value = $this->nullableString($column);

        return $value === null ? null : DateTimeCodec::fromDatabase($value);
    }

    private function value(string $column): mixed
    {
        if (!array_key_exists($column, $this->values)) {
            throw new MappingException(sprintf('Column "%s" is missing.', $column));
        }

        return $this->values[$column];
    }
}
