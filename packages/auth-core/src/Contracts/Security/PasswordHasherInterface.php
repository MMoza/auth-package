<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Security;

use PhpAuth\Core\Domain\Credentials\HashedPassword;

interface PasswordHasherInterface
{
    public function hash(string $plainPassword): HashedPassword;

    public function verify(string $plainPassword, HashedPassword $hash): bool;

    /**
     * Tells whether the hash was produced with outdated parameters.
     */
    public function needsRehash(HashedPassword $hash): bool;
}
