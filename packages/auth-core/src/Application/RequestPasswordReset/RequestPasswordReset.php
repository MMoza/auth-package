<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\RequestPasswordReset;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Notification\PasswordResetSenderInterface;
use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\Email;

/**
 * Starts a password reset for an email address.
 *
 * The outcome is the same whether the address exists, belongs to a disabled
 * account or is unknown, so the request cannot be used to enumerate users
 * (ADR 0022).
 */
final readonly class RequestPasswordReset
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordResetRequestRepositoryInterface $requests,
        private PasswordResetSenderInterface $sender,
        private ClockInterface $clock,
        private PasswordResetPolicy $policy,
        private ?RateLimiterInterface $rateLimiter = null,
    ) {
    }

    public function execute(string $email): void
    {
        $address = Email::fromString($email);
        $this->rateLimiter?->consume('password-reset:' . $address->toString());

        // The token is always generated, so that the time spent does not reveal
        // whether the address exists.
        $token = PasswordResetToken::generate();
        $user = $this->users->findByEmail($address);

        if ($user === null || !$user->canAuthenticate()) {
            return;
        }

        $this->requests->add(PasswordResetRequest::create(
            $user->id(),
            HashedPasswordResetToken::fromToken($token),
            $this->clock->now(),
            $this->policy,
        ));

        $this->sender->send($user->email(), $token);
    }
}
