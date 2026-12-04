<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Http;

/**
 * Cookie sent by the application (ADR 0015).
 *
 * It is always HttpOnly, SameSite=Lax and scoped to the host with Path=/.
 * Secure is applied when the request arrived over HTTPS.
 */
final readonly class Cookie
{
    private function __construct(
        public string $name,
        public string $value,
        public bool $secure,
        public ?int $maxAge,
    ) {
    }

    /**
     * Cookie that lives until the browser is closed.
     */
    public static function session(string $name, string $value, bool $secure): self
    {
        return new self($name, $value, $secure, null);
    }

    /**
     * Cookie that expires after the given number of seconds.
     */
    public static function temporary(string $name, string $value, bool $secure, int $maxAge): self
    {
        return new self($name, $value, $secure, $maxAge);
    }

    /**
     * Cookie that instructs the browser to delete the stored one.
     */
    public static function deletion(string $name, bool $secure): self
    {
        return new self($name, '', $secure, 0);
    }

    public function toHeaderLine(): string
    {
        $parts = [
            $this->name . '=' . $this->value,
            'Path=/',
            'HttpOnly',
            'SameSite=Lax',
        ];

        if ($this->secure) {
            $parts[] = 'Secure';
        }

        if ($this->maxAge !== null) {
            $parts[] = 'Max-Age=' . $this->maxAge;
        }

        return implode('; ', $parts);
    }
}
