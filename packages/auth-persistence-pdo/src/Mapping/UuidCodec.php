<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

/**
 * Converts UUID v7 identifiers between the canonical form used by the domain
 * and the 16 raw bytes stored in BINARY(16) columns (ADR 0012).
 */
final class UuidCodec
{
    private const int BYTES = 16;

    public static function toBinary(string $uuid): string
    {
        $hex = str_replace('-', '', $uuid);

        if (preg_match('/^[0-9a-f]{32}\z/', $hex) !== 1) {
            throw new MappingException('The value is not a canonical UUID.');
        }

        $binary = hex2bin($hex);

        if ($binary === false) {
            throw new MappingException('The value is not a canonical UUID.');
        }

        return $binary;
    }

    public static function fromBinary(string $binary): string
    {
        if (strlen($binary) !== self::BYTES) {
            throw new MappingException('A binary UUID must have 16 bytes.');
        }

        $hex = bin2hex($binary);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
