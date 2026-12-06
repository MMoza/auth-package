<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\StartRegistration;

use DateTimeImmutable;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\EmailVerification;
use RuntimeException;

/**
 * Starts a registration that requires verifying the email address.
 *
 * It creates the account without a password and sends a link where the person
 * chooses one, so that whoever controls the mailbox ends up owning the account
 * (ADR 0023).
 *
 * The outcome is the same whether the address is unknown, pending verification
 * or already registered.
 */
final readonly class StartRegistration
{
    public function __construct(
        private UserRepositoryInterface $users,
        private EmailVerification $verification,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
        private ?RateLimiterInterface $rateLimiter = null,
    ) {
    }

    public function execute(string $email): void
    {
        $address = Email::fromString($email);
        $this->rateLimiter?->consume('registration:' . $address->toString());

        // The token is always generated, even when it will not be used, so that
        // no branch skips the cryptographic work.
        $token = EmailVerificationToken::generate();
        $now = $this->clock->now();
        $user = $this->users->findByEmail($address);

        if ($user === null) {
            $pending = User::registerPending(UserId::fromString($this->idGenerator->generate()), $address, $now);

            try {
                $this->transactions->transactional(function () use ($pending, $token, $now): void {
                    $this->users->add($pending);
                    $this->verification->requests->add($this->request($pending, $token, $now));
                });

                $this->verification->sender->send($pending->email(), $token);

                return;
            } catch (DuplicateEmailException) {
                // Another request created the account in the meantime.
                $user = $this->users->findByEmail($address);

                if ($user === null) {
                    throw new RuntimeException('The account could not be created.');
                }
            }
        }

        if (!$user->status()->isPendingVerification()) {
            return;
        }

        $this->verification->requests->add($this->request($user, $token, $now));
        $this->verification->sender->send($user->email(), $token);
    }

    private function request(User $user, EmailVerificationToken $token, DateTimeImmutable $now): EmailVerificationRequest
    {
        return EmailVerificationRequest::create(
            $user->id(),
            HashedEmailVerificationToken::fromToken($token),
            $now,
            $this->verification->policy,
        );
    }
}
