<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Core\Application\ChangePassword\ChangePasswordRequest;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionResult;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Messages;
use PhpAuth\Example\NativePhp\PageFactory;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLinkRequest;
use PhpAuth\Oidc\Application\BeginPasswordSetup\BeginPasswordSetupRequest;
use PhpAuth\Oidc\Application\SetLocalPassword\SetLocalPasswordRequest;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentityRequest;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\InvalidPasswordSetupProofException;
use PhpAuth\Oidc\Exception\LocalPasswordRequiredException;
use PhpAuth\Oidc\Exception\OidcException;
use PhpAuth\Oidc\Exception\PasswordAlreadySetException;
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
        return $this->profile($request, $session, null, null);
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
            return $this->profile($request, $session, Messages::TOO_MANY_ATTEMPTS, null, 429);
        } catch (InvalidCredentialsException) {
            return $this->profile($request, $session, Messages::WRONG_CURRENT_PASSWORD, null);
        } catch (LocalPasswordRequiredException) {
            return $this->profile($request, $session, Messages::LOCAL_PASSWORD_REQUIRED, null);
        } catch (OidcException) {
            return $this->profile($request, $session, Messages::OIDC_UNAVAILABLE, null, 502);
        }

        return $this->redirectToProvider($request, $result->authorizationUrl, $result->stateCookieValue);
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
            return $this->profile($request, $session, Messages::TOO_MANY_ATTEMPTS, null, 429);
        } catch (InvalidCredentialsException) {
            return $this->profile($request, $session, Messages::WRONG_CURRENT_PASSWORD, null);
        } catch (LocalPasswordRequiredException) {
            return $this->profile($request, $session, Messages::LOCAL_PASSWORD_REQUIRED, null);
        } catch (ExternalIdentityNotFoundException) {
            return $this->profile($request, $session, Messages::IDENTITY_NOT_LINKED, null);
        }

        // Every session of the user has been revoked, including this one.
        return Response::redirect('/login?identity-unlinked=1')
            ->withCookie(Cookie::deletion($this->container->config->sessionCookieName, $request->secure()))
            ->withCookie($this->container->csrfGuard->deletionCookie($request->secure()));
    }

    public function beginPasswordSetup(Request $request, ValidateSessionResult $session): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        try {
            $this->container->loginLimiter->consume('ip:password-setup:' . $request->clientIp());
            $result = $this->container->beginPasswordSetup->execute(new BeginPasswordSetupRequest(
                $session->userId->toString(),
                $request->post('provider') ?? '',
            ));
        } catch (TooManyAttemptsException) {
            return $this->profile($request, $session, Messages::TOO_MANY_ATTEMPTS, null, 429);
        } catch (PasswordAlreadySetException) {
            return $this->profile($request, $session, Messages::PASSWORD_ALREADY_SET, null);
        } catch (ExternalIdentityNotFoundException) {
            return $this->profile($request, $session, Messages::IDENTITY_NOT_LINKED, null);
        } catch (OidcException) {
            return $this->profile($request, $session, Messages::OIDC_UNAVAILABLE, null, 502);
        }

        return $this->redirectToProvider($request, $result->authorizationUrl, $result->stateCookieValue);
    }

    public function setLocalPassword(Request $request, ValidateSessionResult $session): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $proof = $request->post('proof') ?? '';

        try {
            $this->container->setLocalPassword->execute(new SetLocalPasswordRequest(
                $session->userId->toString(),
                $proof,
                $request->post('new_password') ?? '',
            ));
        } catch (InvalidPasswordException) {
            return $this->pages->render($request, 'set-password', [
                'title' => 'Establecer contraseña',
                'proof' => $proof,
                'error' => Messages::WEAK_PASSWORD,
            ]);
        } catch (InvalidPasswordSetupProofException) {
            return $this->profile($request, $session, Messages::PASSWORD_SETUP_EXPIRED, null);
        } catch (PasswordAlreadySetException) {
            return $this->profile($request, $session, Messages::PASSWORD_ALREADY_SET, null);
        }

        return Response::redirect('/profile?password-set=1');
    }

    private function redirectToProvider(Request $request, string $authorizationUrl, string $stateCookieValue): Response
    {
        return Response::redirect($authorizationUrl)
            ->withCookie(Cookie::temporary(
                $this->container->config->oidcStateCookieName,
                $stateCookieValue,
                $request->secure(),
                self::STATE_TTL_SECONDS,
            ));
    }

    private function changePasswordForm(Request $request, ?string $error, int $status = 200): Response
    {
        return $this->pages->render($request, 'change-password', [
            'title' => 'Cambiar contraseña',
            'error' => $error,
        ], $status);
    }

    private function profile(
        Request $request,
        ValidateSessionResult $session,
        ?string $error,
        ?string $notice,
        int $status = 200,
    ): Response {
        $linked = array_map(
            static fn (ExternalIdentity $identity): string => $identity->providerId()->toString(),
            $this->container->listExternalIdentities->execute($session->userId->toString()),
        );

        return $this->pages->render($request, 'profile', [
            'title' => 'Mi cuenta',
            'userId' => $session->userId->toString(),
            'sessionId' => $session->sessionId->toString(),
            'expiresAt' => $session->expiresAt->format('Y-m-d H:i:s \U\T\C'),
            'linkedProviders' => $linked,
            'availableProviders' => array_values(array_diff($this->providerIds(), $linked)),
            'hasLocalPassword' => $this->container->hasLocalPassword->execute($session->userId->toString()),
            'notice' => $notice ?? $this->notice($request),
            'error' => $error,
        ], $status);
    }

    private function notice(Request $request): ?string
    {
        if ($request->query('linked') !== null) {
            return Messages::OIDC_LINKED;
        }

        if ($request->query('password-set') !== null) {
            return Messages::PASSWORD_SET;
        }

        return null;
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
