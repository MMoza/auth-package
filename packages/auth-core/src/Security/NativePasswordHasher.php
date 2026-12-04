<?php

declare(strict_types=1);

namespace PhpAuth\Core\Security;

use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Domain\Credentials\HashedPassword;

/**
 * Password hasher based on the native PHP functions (ADR 0011).
 *
 * Argon2id is used when the runtime supports it, with explicit parameters so
 * that a change of PHP defaults does not silently change the cost. Otherwise
 * bcrypt is used.
 */
final class NativePasswordHasher implements PasswordHasherInterface
{
    private const int ARGON2ID_MEMORY_COST = 65536;
    private const int ARGON2ID_TIME_COST = 4;
    private const int ARGON2ID_THREADS = 1;
    private const int BCRYPT_COST = 12;

    private readonly string $algorithm;

    /** @var array<string, int> */
    private readonly array $options;

    public function __construct()
    {
        if (in_array('argon2id', password_algos(), true)) {
            $this->algorithm = 'argon2id';
            $this->options = [
                'memory_cost' => self::ARGON2ID_MEMORY_COST,
                'time_cost' => self::ARGON2ID_TIME_COST,
                'threads' => self::ARGON2ID_THREADS,
            ];

            return;
        }

        $this->algorithm = '2y';
        $this->options = ['cost' => self::BCRYPT_COST];
    }

    public function hash(string $plainPassword): HashedPassword
    {
        return HashedPassword::fromString(password_hash($plainPassword, $this->algorithm, $this->options));
    }

    public function verify(string $plainPassword, HashedPassword $hash): bool
    {
        return password_verify($plainPassword, $hash->toString());
    }

    public function needsRehash(HashedPassword $hash): bool
    {
        return password_needs_rehash($hash->toString(), $this->algorithm, $this->options);
    }
}
