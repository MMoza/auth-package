<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionResult;
use PhpAuth\Core\Domain\Identity\InvalidProviderIdException;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Messages;
use PhpAuth\Example\NativePhp\PageFactory;
use PhpAuth\Oidc\Application\CompleteOidcLogin\Authenticated;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLoginRequest;
use PhpAuth\Oidc\Application\CompleteOidcLogin\LinkingRequired;
use PhpAuth\Oidc\Application\LinkExternalIdentity\LinkExternalIdentityRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Exception\ExternalIdentityAlreadyLinkedException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Exception\OidcException;
use PhpAuth\Oidc\Exception\UnknownProviderException;

/**
 * Start and callback of the OpenID Connect flow, for both authentication and
 * linking an identity to the current account.
 */
final readonly class OidcController
{
    private const int STATE_TTL_SECONDS = 600;

    public function __construct(
        private Container $container,
        private PageFactory $pages,
    ) {
    }

    public function start(Request $request, string $providerId): Response
    {
        try {
            $result = $this->container->startOidcLogin->execute(new StartOidcLoginRequest($providerId));
        } catch (UnknownProviderException | InvalidProviderIdException) {
            return Response::html($this->pages->renderError(Messages::NOT_FOUND), 404);
        } catch (OidcException) {
            return Response::html($this->pages->renderError(Messages::OIDC_UNAVAILABLE), 502);
        }

        return Response::redirect($result->authorizationUrl)
            ->withCookie(Cookie::temporary(
                $this->container->config->oidcStateCookieName,
                $result->stateCookieValue,
                $request->secure(),
                self::STATE_TTL_SECONDS,
            ));
    }

    public function callback(Request $request, string $providerId, ?ValidateSessionResult $session): Response
    {
        $stateCookie = $request->cookie($this->container->config->oidcStateCookieName) ?? '';
        $clearState = Cookie::deletion($this->container->config->oidcStateCookieName, $request->secure());

        try {
            $isLinking = $this->container->oidcStateSigner->isLinkingFlow(
                $stateCookie,
                ProviderId::fromString($providerId),
                $this->container->clock->now(),
            );
        } catch (InvalidAuthorizationStateException | InvalidProviderIdException) {
            return $this->failure($clearState, Messages::OIDC_FAILED, 400);
        }

        if ($isLinking) {
            return $this->link($request, $providerId, $stateCookie, $session, $clearState);
        }

        return $this->authenticate($request, $providerId, $stateCookie, $clearState);
    }

    private function link(
        Request $request,
        string $providerId,
        string $stateCookie,
        ?ValidateSessionResult $session,
        Cookie $clearState,
    ): Response {
        if ($session === null) {
            return Response::redirect('/login?link-expired=1')->withCookie($clearState);
        }

        try {
            $this->container->linkExternalIdentity->execute(new LinkExternalIdentityRequest(
                $providerId,
                $request->query('code') ?? '',
                $request->query('state') ?? '',
                $stateCookie,
                $session->userId->toString(),
            ));
        } catch (ExternalIdentityAlreadyLinkedException) {
            return $this->failure($clearState, Messages::OIDC_ALREADY_LINKED, 409);
        } catch (OidcException | UserCannotAuthenticateException) {
            return $this->failure($clearState, Messages::OIDC_FAILED, 400);
        }

        return Response::redirect('/profile?linked=1')->withCookie($clearState);
    }

    private function authenticate(Request $request, string $providerId, string $stateCookie, Cookie $clearState): Response
    {
        try {
            $result = $this->container->completeOidcLogin->execute(new CompleteOidcLoginRequest(
                $providerId,
                $request->query('code') ?? '',
                $request->query('state') ?? '',
                $stateCookie,
            ));
        } catch (OidcException | UserCannotAuthenticateException) {
            return $this->failure($clearState, Messages::OIDC_FAILED, 400);
        }

        if ($result instanceof LinkingRequired) {
            return $this->failure($clearState, Messages::OIDC_LINKING_REQUIRED, 409);
        }

        if (!$result instanceof Authenticated) {
            return $this->failure($clearState, Messages::OIDC_FAILED, 400);
        }

        return Response::redirect('/profile')
            ->withCookie(Cookie::session(
                $this->container->config->sessionCookieName,
                $result->token->toString(),
                $request->secure(),
            ))
            ->withCookie($this->container->csrfGuard->rotate($request))
            ->withCookie($clearState);
    }

    private function failure(Cookie $clearState, string $message, int $status): Response
    {
        return Response::html($this->pages->renderError($message), $status)->withCookie($clearState);
    }
}
