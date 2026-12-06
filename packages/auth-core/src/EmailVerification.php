<?php

declare(strict_types=1);

namespace PhpAuth\Core;

use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Contracts\Persistence\EmailVerificationRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;

/**
 * Configuration of registration with email verification.
 *
 * When an Auth instance has it, registration is done in two steps: the address
 * is verified first, and the password is chosen from the link (ADR 0023).
 */
final readonly class EmailVerification
{
    public function __construct(
        public EmailVerificationRequestRepositoryInterface $requests,
        public EmailVerificationSenderInterface $sender,
        public EmailVerificationPolicy $policy,
    ) {
    }
}
