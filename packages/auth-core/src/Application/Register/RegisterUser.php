<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Register;

use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Registers a local user with an email address and a password.
 */
final readonly class RegisterUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CredentialRepositoryInterface $credentials,
        private PasswordHasherInterface $passwordHasher,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
        private ?RateLimiterInterface $rateLimiter = null,
    ) {
    }

    /**
     * @throws DuplicateEmailException when the email address is already registered
     */
    public function execute(RegisterUserRequest $request): RegisterUserResult
    {
        $email = Email::fromString($request->email);
        $this->rateLimiter?->consume('register:' . $email->toString());

        // The hash is computed before the availability check, so that the
        // response time does not reveal whether the address already exists.
        $passwordHash = $this->passwordHasher->hash(PlainPassword::fromString($request->password)->toString());
        $now = $this->clock->now();

        return $this->transactions->transactional(function () use ($email, $passwordHash, $now): RegisterUserResult {
            if ($this->users->findByEmail($email) !== null) {
                throw new DuplicateEmailException('The email address is already registered.');
            }

            $user = User::register(UserId::fromString($this->idGenerator->generate()), $email, $now);
            $this->users->add($user);

            $credential = Credential::create(
                CredentialId::fromString($this->idGenerator->generate()),
                $user->id(),
                $passwordHash,
                $now,
            );
            $this->credentials->add($credential);

            return new RegisterUserResult($user->id(), $user->email());
        });
    }
}
