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

/**
 * Pages that require an authenticated session.
 */
final readonly class ProfileController
{
    public function __construct(
        private Container $container,
        private PageFactory $pages,
    ) {
    }

    public function show(Request $request, ValidateSessionResult $session): Response
    {
        return $this->pages->render($request, 'profile', [
            'title' => 'Mi cuenta',
            'userId' => $session->userId->toString(),
            'sessionId' => $session->sessionId->toString(),
            'expiresAt' => $session->expiresAt->format('Y-m-d H:i:s \U\T\C'),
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

    private function changePasswordForm(Request $request, ?string $error, int $status = 200): Response
    {
        return $this->pages->render($request, 'change-password', [
            'title' => 'Cambiar contraseña',
            'error' => $error,
        ], $status);
    }
}
