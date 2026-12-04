<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Domain\Credentials\HashedPassword;

/**
 * Deterministic password hasher for tests. It never runs a real hashing
 * algorithm, so use case tests stay fast.
 */
final class FakePasswordHasher implements PasswordHasherInterface
{
    public bool $forceRehash = false;

    public function __construct(private readonly OperationLog $log)
    {
    }

    public function hash(string $plainPassword): HashedPassword
    {
        $this->log->record('hasher.hash');

        return HashedPassword::fromString('fake$' . $plainPassword);
    }

    public function verify(string $plainPassword, HashedPassword $hash): bool
    {
        $this->log->record('hasher.verify');

        return hash_equals('fake$' . $plainPassword, $hash->toString());
    }

    public function needsRehash(HashedPassword $hash): bool
    {
        return $this->forceRehash;
    }
}
