<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Login;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\PasswordHasherInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Contracts\Security\SessionTokenGeneratorInterface;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;

/**
 * Verifies local credentials and starts a session.
 */
final class LoginUser
{
    private const string INVALID_CREDENTIALS = 'The email address or the password is not valid.';

    private ?HashedPassword $dummyHash = null;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly CredentialRepositoryInterface $credentials,
        private readonly SessionRepositoryInterface $sessions,
        private readonly PasswordHasherInterface $passwordHasher,
        private readonly SessionTokenGeneratorInterface $tokenGenerator,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly ClockInterface $clock,
        private readonly SessionExpirationPolicy $expirationPolicy,
        private readonly ?RateLimiterInterface $rateLimiter = null,
    ) {
    }

    /**
     * @throws InvalidCredentialsException     when the email or the password is not valid
     * @throws UserCannotAuthenticateException when the password is correct but the user cannot authenticate
     */
    public function execute(LoginUserRequest $request): LoginUserResult
    {
        $email = Email::fromString($request->email);
        $this->rateLimiter?->consume('login:' . $email->toString());

        // An oversized password cannot have been registered, so it is rejected
        // without spending time on a verification.
        if (strlen($request->password) > PlainPassword::MAX_LENGTH) {
            throw new InvalidCredentialsException(self::INVALID_CREDENTIALS);
        }

        $user = $this->users->findByEmail($email);
        $credential = $user === null ? null : $this->credentials->findByUserId($user->id());

        if ($user === null || $credential === null) {
            // The password is verified against a decoy hash, so that the
            // response time does not reveal whether the address exists.
            $this->passwordHasher->verify($request->password, $this->dummyHash());

            throw new InvalidCredentialsException(self::INVALID_CREDENTIALS);
        }

        if (!$this->passwordHasher->verify($request->password, $credential->passwordHash())) {
            throw new InvalidCredentialsException(self::INVALID_CREDENTIALS);
        }

        if (!$user->canAuthenticate()) {
            throw new UserCannotAuthenticateException('The user is not allowed to authenticate.');
        }

        $now = $this->clock->now();

        if ($this->passwordHasher->needsRehash($credential->passwordHash())) {
            $credential->changePasswordHash($this->passwordHasher->hash($request->password), $now);
            $this->credentials->update($credential);
        }

        $token = $this->tokenGenerator->generate();
        $session = Session::start(
            SessionId::fromString($this->idGenerator->generate()),
            $user->id(),
            HashedSessionToken::fromToken($token),
            $now,
            $this->expirationPolicy,
        );
        $this->sessions->add($session);

        return new LoginUserResult($token, $session->expiresAt(), $user->id());
    }

    /**
     * Hash of a random value, used only to spend the same time as a real
     * verification when there is nothing to verify against.
     */
    private function dummyHash(): HashedPassword
    {
        return $this->dummyHash ??= $this->passwordHasher->hash(bin2hex(random_bytes(32)));
    }
}
