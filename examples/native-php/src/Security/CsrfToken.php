<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Security;

/**
 * CSRF token for the double submit pattern (ADR 0015).
 *
 * The value lives in an HttpOnly cookie and is echoed into a hidden form field.
 * A cross-site attacker can neither read the cookie nor forge a matching pair.
 */
final class CsrfToken
{
    private const int BYTES = 32;

    private const string PATTERN = '/^[A-Za-z0-9_-]{43}\z/';

    public function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(self::BYTES)), '+/', '-_'), '=');
    }

    /**
     * Returns the stored token when it is well formed, and null otherwise.
     */
    public function current(?string $cookieValue): ?string
    {
        return $cookieValue !== null && $this->isWellFormed($cookieValue) ? $cookieValue : null;
    }

    public function matches(?string $cookieValue, ?string $submitted): bool
    {
        if ($cookieValue === null || $submitted === null) {
            return false;
        }

        if (!$this->isWellFormed($cookieValue) || !$this->isWellFormed($submitted)) {
            return false;
        }

        return hash_equals($cookieValue, $submitted);
    }

    private function isWellFormed(string $value): bool
    {
        return preg_match(self::PATTERN, $value) === 1;
    }
}
