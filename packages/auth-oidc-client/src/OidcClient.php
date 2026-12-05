<?php

declare(strict_types=1);

namespace PhpAuth\Oidc;

use PhpAuth\Core\Auth;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLink;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLinkRequest;
use PhpAuth\Oidc\Application\BeginPasswordSetup\BeginPasswordSetup;
use PhpAuth\Oidc\Application\BeginPasswordSetup\BeginPasswordSetupRequest;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLogin;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLoginRequest;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLoginResult;
use PhpAuth\Oidc\Application\LinkExternalIdentity\LinkExternalIdentity;
use PhpAuth\Oidc\Application\LinkExternalIdentity\LinkExternalIdentityRequest;
use PhpAuth\Oidc\Application\SetLocalPassword\SetLocalPassword;
use PhpAuth\Oidc\Application\SetLocalPassword\SetLocalPasswordRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginResult;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentity;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentityRequest;
use PhpAuth\Oidc\Application\VerifyPasswordSetup\VerifyPasswordSetup;
use PhpAuth\Oidc\Application\VerifyPasswordSetup\VerifyPasswordSetupRequest;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\TokenEndpointClient;

/**
 * Entry point of the OpenID Connect client: one object that wires the use cases
 * of the package on top of an Auth instance (ADR 0020).
 *
 * The start methods return the authorization URL and the signed state that the
 * application must transport until the callback. The callback methods receive
 * that state back.
 */
final readonly class OidcClient
{
    public function __construct(
        private Auth $auth,
        private ProviderRegistry $providers,
        private DiscoveryClient $discovery,
        private TokenEndpointClient $tokenEndpoint,
        private IdTokenValidator $idTokenValidator,
        private SignedAuthorizationState $stateSigner,
        private SignedPasswordSetupProof $proofs,
    ) {
    }

    public function startLogin(string $providerId): StartOidcLoginResult
    {
        return $this->start()->execute(new StartOidcLoginRequest($providerId));
    }

    public function completeLogin(
        string $providerId,
        string $code,
        string $state,
        string $stateCookieValue,
    ): CompleteOidcLoginResult {
        return (new CompleteOidcLogin(
            $this->providers,
            $this->discovery,
            $this->stateSigner,
            $this->tokenEndpoint,
            $this->idTokenValidator,
            $this->auth->users,
            $this->auth->externalIdentities,
            $this->auth->sessions,
            $this->auth->tokenGenerator,
            $this->auth->idGenerator,
            $this->auth->clock,
            $this->auth->sessionPolicy,
            $this->auth->transactions,
        ))->execute(new CompleteOidcLoginRequest($providerId, $code, $state, $stateCookieValue));
    }

    public function beginLink(string $userId, string $providerId, string $currentPassword): StartOidcLoginResult
    {
        return (new BeginExternalIdentityLink(
            $this->auth->users,
            $this->auth->credentials,
            $this->auth->passwordHasher,
            $this->start(),
        ))->execute(new BeginExternalIdentityLinkRequest($userId, $providerId, $currentPassword));
    }

    public function link(
        string $providerId,
        string $code,
        string $state,
        string $stateCookieValue,
        string $authenticatedUserId,
    ): void {
        (new LinkExternalIdentity(
            $this->providers,
            $this->discovery,
            $this->stateSigner,
            $this->tokenEndpoint,
            $this->idTokenValidator,
            $this->auth->externalIdentities,
            $this->auth->clock,
        ))->execute(new LinkExternalIdentityRequest(
            $providerId,
            $code,
            $state,
            $stateCookieValue,
            $authenticatedUserId,
        ));
    }

    public function unlink(string $userId, string $providerId, string $currentPassword): void
    {
        (new UnlinkExternalIdentity(
            $this->auth->users,
            $this->auth->credentials,
            $this->auth->externalIdentities,
            $this->auth->sessions,
            $this->auth->passwordHasher,
            $this->auth->clock,
            $this->auth->transactions,
        ))->execute(new UnlinkExternalIdentityRequest($userId, $providerId, $currentPassword));
    }

    public function beginPasswordSetup(string $userId, string $providerId): StartOidcLoginResult
    {
        return (new BeginPasswordSetup(
            $this->auth->users,
            $this->auth->credentials,
            $this->auth->externalIdentities,
            $this->start(),
        ))->execute(new BeginPasswordSetupRequest($userId, $providerId));
    }

    /**
     * @return string the proof that allows the account to set a local password
     */
    public function verifyPasswordSetup(
        string $providerId,
        string $code,
        string $state,
        string $stateCookieValue,
        string $authenticatedUserId,
    ): string {
        return (new VerifyPasswordSetup(
            $this->providers,
            $this->discovery,
            $this->stateSigner,
            $this->tokenEndpoint,
            $this->idTokenValidator,
            $this->auth->users,
            $this->auth->externalIdentities,
            $this->proofs,
            $this->auth->clock,
        ))->execute(new VerifyPasswordSetupRequest(
            $providerId,
            $code,
            $state,
            $stateCookieValue,
            $authenticatedUserId,
        ));
    }

    public function setLocalPassword(string $authenticatedUserId, string $proof, string $newPassword): void
    {
        (new SetLocalPassword(
            $this->proofs,
            $this->auth->users,
            $this->auth->credentials,
            $this->auth->passwordHasher,
            $this->auth->idGenerator,
            $this->auth->clock,
            $this->auth->transactions,
        ))->execute(new SetLocalPasswordRequest($authenticatedUserId, $proof, $newPassword));
    }

    /**
     * Tells the purpose of the flow that the state belongs to, so that the
     * application can route the callback.
     */
    public function purposeOf(string $stateCookieValue, string $providerId): FlowPurpose
    {
        return $this->stateSigner->purposeOf(
            $stateCookieValue,
            ProviderId::fromString($providerId),
            $this->auth->clock->now(),
        );
    }

    private function start(): StartOidcLogin
    {
        return new StartOidcLogin($this->providers, $this->discovery, $this->stateSigner, $this->auth->clock);
    }
}
