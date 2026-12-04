<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Security;

use PhpAuth\Core\Application\Exception\TooManyAttemptsException;

interface RateLimiterInterface
{
    /**
     * Consumes one attempt for the given key.
     *
     * @throws TooManyAttemptsException when the limit is exceeded
     */
    public function consume(string $key): void;
}
