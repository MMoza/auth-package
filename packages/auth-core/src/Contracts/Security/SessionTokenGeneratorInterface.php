<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Security;

use PhpAuth\Core\Domain\Session\SessionToken;

interface SessionTokenGeneratorInterface
{
    /**
     * Generates an opaque session token from a cryptographically secure source.
     */
    public function generate(): SessionToken;
}
