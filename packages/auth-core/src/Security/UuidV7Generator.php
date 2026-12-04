<?php

declare(strict_types=1);

namespace PhpAuth\Core\Security;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use RuntimeException;

/**
 * Generates UUID v7 identifiers (RFC 9562).
 *
 * Layout: 48 bit Unix timestamp in milliseconds, 4 bit version, 12 bit counter
 * and 62 random bits with the RFC variant.
 *
 * The counter makes the identifiers of a single generator strictly increasing,
 * including within the same millisecond and when the clock steps backwards. If
 * more than 4096 identifiers are generated in the same millisecond, the
 * timestamp advances one millisecond to preserve the order.
 */
final class UuidV7Generator implements IdGeneratorInterface
{
    private const int MAX_COUNTER = 0xFFF;
    private const int MAX_TIMESTAMP_MS = 0xFFFFFFFFFFFF;

    private ?int $lastTimestampMs = null;

    private int $counter = 0;

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function generate(): string
    {
        $timestampMs = (int) $this->clock->now()->format('Uv');

        if ($this->lastTimestampMs !== null && $timestampMs <= $this->lastTimestampMs) {
            $this->counter++;

            if ($this->counter > self::MAX_COUNTER) {
                $this->lastTimestampMs++;
                $this->counter = 0;
            }
        } else {
            $this->lastTimestampMs = $timestampMs;
            $this->counter = 0;
        }

        $timestampMs = $this->lastTimestampMs;

        if ($timestampMs < 0 || $timestampMs > self::MAX_TIMESTAMP_MS) {
            throw new RuntimeException('The current time cannot be represented in a UUID v7.');
        }

        $timestampHex = str_pad(dechex($timestampMs), 12, '0', STR_PAD_LEFT);
        $counterHex = str_pad(dechex($this->counter), 3, '0', STR_PAD_LEFT);
        $randomHex = bin2hex($this->randomVariantBytes());

        return sprintf(
            '%s-%s-7%s-%s-%s',
            substr($timestampHex, 0, 8),
            substr($timestampHex, 8, 4),
            $counterHex,
            substr($randomHex, 0, 4),
            substr($randomHex, 4, 12),
        );
    }

    /**
     * Returns 8 random bytes whose first byte carries the RFC variant bits 10.
     */
    private function randomVariantBytes(): string
    {
        $bytes = random_bytes(8);
        $bytes[0] = chr((ord($bytes[0]) & 0x3F) | 0x80);

        return $bytes;
    }
}
