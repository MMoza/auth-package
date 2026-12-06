<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use PDO;
use PhpAuth\Core\Auth;
use PhpAuth\Core\AuthRateLimiters;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Contracts\Notification\PasswordResetSenderInterface;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\EmailVerification;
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
        ?PasswordResetPolicy $passwordResetPolicy = null,
        ?AuthRateLimiters $rateLimiters = null,
        ?PasswordResetSenderInterface $passwordResetSender = null,
        ?EmailVerificationSenderInterface $emailVerificationSender = null,
        ?EmailVerificationPolicy $emailVerificationPolicy = null,
        ?PendingRegistrationPolicy $pendingRegistrationPolicy = null,
        ?ClockInterface $clock = null,
    ): Auth {
        $clock ??= new SystemClock();

        return new Auth(
            users: new PdoUserRepository($pdo),
            credentials: new PdoCredentialRepository($pdo),
            sessions: new PdoSessionRepository($pdo),
            externalIdentities: new PdoExternalIdentityRepository($pdo),
            passwordResetRequests: new PdoPasswordResetRequestRepository($pdo),
            transactions: new PdoTransactionManager($pdo),
            clock: $clock,
            passwordHasher: new NativePasswordHasher(),
            idGenerator: new UuidV7Generator($clock),
            tokenGenerator: new RandomSessionTokenGenerator(),
            sessionPolicy: $sessionPolicy ?? SessionExpirationPolicy::default(),
            passwordResetPolicy: $passwordResetPolicy ?? PasswordResetPolicy::default(),
            rateLimiters: $rateLimiters ?? new AuthRateLimiters(),
            passwordResetSender: $passwordResetSender,
            emailVerification: $emailVerificationSender === null
                ? null
                : new EmailVerification(
                    requests: new PdoEmailVerificationRequestRepository($pdo),
                    sender: $emailVerificationSender,
                    policy: $emailVerificationPolicy ?? EmailVerificationPolicy::default(),
                ),
            pendingRegistrationPolicy: $pendingRegistrationPolicy ?? PendingRegistrationPolicy::default(),
        );
    }
}
