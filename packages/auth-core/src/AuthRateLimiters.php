<?php

declare(strict_types=1);

namespace PhpAuth\Core;

use PhpAuth\Core\Contracts\Security\RateLimiterInterface;

/**
 * Rate limiters of the entry points, by purpose.
 *
 * Login, direct registration, password reset and registration with email
 * verification have different abuse profiles, so each one can have its own
 * limits. A limiter is consulted by the use case with a key per purpose and
 * per email; limits by IP are applied by the application.
 */
final readonly class AuthRateLimiters
{
    public function __construct(
        public ?RateLimiterInterface $login = null,
        public ?RateLimiterInterface $register = null,
        public ?RateLimiterInterface $passwordReset = null,
        public ?RateLimiterInterface $registration = null,
    ) {
    }
}
