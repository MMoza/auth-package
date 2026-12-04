<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\CompleteOidcLogin;

use DateTimeImmutable;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Contracts\Security\IdGeneratorInterface;
use PhpAuth\Core\Contracts\Security\SessionTokenGeneratorInterface;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Oidc\Exception\EmailNotVerifiedException;
use PhpAuth\Oidc\Exception\IdentityResolutionException;
use PhpAuth\Oidc\Exception\IdTokenValidationException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\OidcProvider;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Token\IdTokenClaims;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\TokenEndpointClient;

/**
 * Handles the callback of the authorization code flow.
 *
 * It verifies the state, exchanges the code, validates the ID Token, resolves
 * the external identity and creates a local session. The provider tokens are
 * never kept.
 */
final readonly class CompleteOidcLogin
{
    public function __construct(
        private ProviderRegistry $providers,
        private DiscoveryClient $discovery,
        private SignedAuthorizationState $stateSigner,
        private TokenEndpointClient $tokenEndpoint,
        private IdTokenValidator $idTokenValidator,
        private UserRepositoryInterface $users,
        private ExternalIdentityRepositoryInterface $externalIdentities,
        private SessionRepositoryInterface $sessions,
        private SessionTokenGeneratorInterface $tokenGenerator,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private SessionExpirationPolicy $expirationPolicy,
        private TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @throws InvalidAuthorizationStateException when the state is missing, forged, expired or does not match
     * @throws EmailNotVerifiedException           when a new account would be needed and the email is not verified
     * @throws UserCannotAuthenticateException     when the local user is not allowed to authenticate
     */
    public function execute(CompleteOidcLoginRequest $request): CompleteOidcLoginResult
    {
        $provider = $this->providers->get(ProviderId::fromString($request->providerId));
        $now = $this->clock->now();
        $state = $this->stateSigner->decode($request->stateCookieValue, $provider->id, $now);

        if ($state->purpose !== FlowPurpose::Authenticate) {
            throw new InvalidAuthorizationStateException('The authorization state does not belong to an authentication flow.');
        }

        if (!hash_equals($state->state, $request->state)) {
            throw new InvalidAuthorizationStateException('The authorization state does not match the callback.');
        }

        $document = $this->discovery->documentFor($provider);
        $tokens = $this->tokenEndpoint->exchange($provider, $document, $request->code, $state->codeVerifier);
        $claims = $this->idTokenValidator->validate(
            $tokens->idToken,
            $provider,
            $document,
            $state->nonce,
            $tokens->accessToken,
        );

        $resolved = $this->resolveUser($provider, $claims, $now);

        if ($resolved instanceof LinkingRequired) {
            return $resolved;
        }

        $token = $this->tokenGenerator->generate();
        $session = Session::start(
            SessionId::fromString($this->idGenerator->generate()),
            $resolved->id(),
            HashedSessionToken::fromToken($token),
            $now,
            $this->expirationPolicy,
        );
        $this->sessions->add($session);

        return new Authenticated($token, $session->expiresAt(), $resolved->id());
    }

    private function resolveUser(OidcProvider $provider, IdTokenClaims $claims, DateTimeImmutable $now): User|LinkingRequired
    {
        $identity = $this->externalIdentities->findByProviderAndSubject($provider->id, $claims->subject);

        if ($identity !== null) {
            return $this->userOf($identity);
        }

        if ($claims->email === null || !$claims->emailVerified) {
            throw new EmailNotVerifiedException('The provider did not assert a verified email address.');
        }

        try {
            $email = Email::fromString($claims->email);
        } catch (InvalidEmailException $exception) {
            throw new IdTokenValidationException('The ID Token email address is not valid.', 0, $exception);
        }

        if ($this->users->findByEmail($email) !== null) {
            return new LinkingRequired($provider->id, $claims->subject, $email);
        }

        $user = User::register(UserId::fromString($this->idGenerator->generate()), $email, $now);
        $link = ExternalIdentity::link($user->id(), $provider->id, $claims->subject, $now);

        try {
            $this->transactions->transactional(function () use ($user, $link): void {
                $this->users->add($user);
                $this->externalIdentities->add($link);
            });
        } catch (DuplicateEmailException) {
            // Another registration took the address while this callback was running.
            return new LinkingRequired($provider->id, $claims->subject, $email);
        } catch (DuplicateExternalIdentityException) {
            // Another callback linked the same identity while this one was running.
            $existing = $this->externalIdentities->findByProviderAndSubject($provider->id, $claims->subject);

            if ($existing === null) {
                throw new IdentityResolutionException('The external identity could not be linked.');
            }

            return $this->userOf($existing);
        }

        return $user;
    }

    private function userOf(ExternalIdentity $identity): User
    {
        $user = $this->users->findById($identity->userId());

        if ($user === null) {
            throw new IdentityResolutionException('The linked local user does not exist.');
        }

        if (!$user->canAuthenticate()) {
            throw new UserCannotAuthenticateException('The user is not allowed to authenticate.');
        }

        return $user;
    }
}
