<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use PDO;
use PhpAuth\Core\Auth;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\NativePasswordHasher;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;

/**
 * Builds an Auth instance backed by PDO repositories and the native
 * implementations of the core (ADR 0020).
 */
final class PdoAuthFactory
{
    public static function create(
        PDO $pdo,
        ?SessionExpirationPolicy $sessionPolicy = null,
        ?RateLimiterInterface $loginRateLimiter = null,
        ?RateLimiterInterface $registerRateLimiter = null,
        ?ClockInterface $clock = null,
    ): Auth {
        $clock ??= new SystemClock();

        return new Auth(
            users: new PdoUserRepository($pdo),
            credentials: new PdoCredentialRepository($pdo),
            sessions: new PdoSessionRepository($pdo),
            externalIdentities: new PdoExternalIdentityRepository($pdo),
            transactions: new PdoTransactionManager($pdo),
            clock: $clock,
            passwordHasher: new NativePasswordHasher(),
            idGenerator: new UuidV7Generator($clock),
            tokenGenerator: new RandomSessionTokenGenerator(),
            sessionPolicy: $sessionPolicy ?? SessionExpirationPolicy::default(),
            loginRateLimiter: $loginRateLimiter,
            registerRateLimiter: $registerRateLimiter,
        );
    }
}
