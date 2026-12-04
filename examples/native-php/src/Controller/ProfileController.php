<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Core\Application\ChangePassword\ChangePasswordRequest;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionResult;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Messages;
use PhpAuth\Example\NativePhp\PageFactory;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLinkRequest;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentityRequest;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\LocalPasswordRequiredException;
use PhpAuth\Oidc\Exception\OidcException;
use PhpAuth\Oidc\Provider\OidcProvider;

/**
 * Pages that require an authenticated session.
 */
final readonly class ProfileController
{
    private const int STATE_TTL_SECONDS = 600;

    public function __construct(
        private Container $container,
        private PageFactory $pages,
    ) {
    }

    public function show(Request $request, ValidateSessionResult $session): Response
    {
        $linked = array_map(
            static fn (\PhpAuth\Core\Domain\Identity\ExternalIdentity $identity): string => $identity->providerId()->toString(),
            $this->container->listExternalIdentities->execute($session->userId->toString()),
        );

        return $this->pages->render($request, 'profile', [
            'title' => 'Mi cuenta',
            'userId' => $session->userId->toString(),
            'sessionId' => $session->sessionId->toString(),
            'expiresAt' => $session->expiresAt->format('Y-m-d H:i:s \U\T\C'),
            'linkedProviders' => $linked,
            'availableProviders' => array_values(array_diff($this->providerIds(), $linked)),
            'notice' => $request->query('linked') !== null ? Messages::OIDC_LINKED : null,
            'error' => null,
        ]);
    }

    public function showChangePassword(Request $request): Response
    {
        return $this->changePasswordForm($request, null);
    }

    public function changePassword(Request $request, ValidateSessionResult $session): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        try {
            $this->container->loginLimiter->consume('ip:change-password:' . $request->clientIp());
            $this->container->changePassword->execute(new ChangePasswordRequest(
                $session->userId->toString(),
                $request->post('current_password') ?? '',
                $request->post('new_password') ?? '',
            ));
        } catch (TooManyAttemptsException) {
            return $this->changePasswordForm($request, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (InvalidCredentialsException) {
            return $this->changePasswordForm($request, Messages::WRONG_CURRENT_PASSWORD);
        } catch (InvalidPasswordException) {
            return $this->changePasswordForm($request, Messages::WEAK_PASSWORD);
        }

        // Every session of the user has been revoked, including this one.
        return Response::redirect('/login?password-changed=1')
            ->withCookie(Cookie::deletion($this->container->config->sessionCookieName, $request->secure()))
            ->withCookie($this->container->csrfGuard->deletionCookie($request->secure()));
    }

    public function beginLink(Request $request, ValidateSessionResult $session): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        try {
            $this->container->loginLimiter->consume('ip:link-identity:' . $request->clientIp());
            $result = $this->container->beginExternalIdentityLink->execute(new BeginExternalIdentityLinkRequest(
                $session->userId->toString(),
                $request->post('provider') ?? '',
                $request->post('current_password') ?? '',
            ));
        } catch (TooManyAttemptsException) {
            return $this->profileWithError($request, $session, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (InvalidCredentialsException) {
            return $this->profileWithError($request, $session, Messages::WRONG_CURRENT_PASSWORD);
        } catch (LocalPasswordRequiredException) {
            return $this->profileWithError($request, $session, Messages::LOCAL_PASSWORD_REQUIRED);
        } catch (OidcException) {
            return $this->profileWithError($request, $session, Messages::OIDC_UNAVAILABLE, 502);
        }

        return Response::redirect($result->authorizationUrl)
            ->withCookie(Cookie::temporary(
                $this->container->config->oidcStateCookieName,
                $result->stateCookieValue,
                $request->secure(),
                self::STATE_TTL_SECONDS,
            ));
    }

    public function unlink(Request $request, ValidateSessionResult $session): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        try {
            $this->container->loginLimiter->consume('ip:unlink-identity:' . $request->clientIp());
            $this->container->unlinkExternalIdentity->execute(new UnlinkExternalIdentityRequest(
                $session->userId->toString(),
                $request->post('provider') ?? '',
                $request->post('current_password') ?? '',
            ));
        } catch (TooManyAttemptsException) {
            return $this->profileWithError($request, $session, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (InvalidCredentialsException) {
            return $this->profileWithError($request, $session, Messages::WRONG_CURRENT_PASSWORD);
        } catch (LocalPasswordRequiredException) {
            return $this->profileWithError($request, $session, Messages::LOCAL_PASSWORD_REQUIRED);
        } catch (ExternalIdentityNotFoundException) {
            return $this->profileWithError($request, $session, Messages::IDENTITY_NOT_LINKED);
        }

        // Every session of the user has been revoked, including this one.
        return Response::redirect('/login?identity-unlinked=1')
            ->withCookie(Cookie::deletion($this->container->config->sessionCookieName, $request->secure()))
            ->withCookie($this->container->csrfGuard->deletionCookie($request->secure()));
    }

    private function changePasswordForm(Request $request, ?string $error, int $status = 200): Response
    {
        return $this->pages->render($request, 'change-password', [
            'title' => 'Cambiar contraseña',
            'error' => $error,
        ], $status);
    }

    private function profileWithError(
        Request $request,
        ValidateSessionResult $session,
        string $error,
        int $status = 200,
    ): Response {
        $linked = array_map(
            static fn (\PhpAuth\Core\Domain\Identity\ExternalIdentity $identity): string => $identity->providerId()->toString(),
            $this->container->listExternalIdentities->execute($session->userId->toString()),
        );

        return $this->pages->render($request, 'profile', [
            'title' => 'Mi cuenta',
            'userId' => $session->userId->toString(),
            'sessionId' => $session->sessionId->toString(),
            'expiresAt' => $session->expiresAt->format('Y-m-d H:i:s \U\T\C'),
            'linkedProviders' => $linked,
            'availableProviders' => array_values(array_diff($this->providerIds(), $linked)),
            'notice' => null,
            'error' => $error,
        ], $status);
    }

    /**
     * @return list<string>
     */
    private function providerIds(): array
    {
        return array_map(
            static fn (OidcProvider $provider): string => $provider->id->toString(),
            $this->container->config->oidcProviders,
        );
    }
}
