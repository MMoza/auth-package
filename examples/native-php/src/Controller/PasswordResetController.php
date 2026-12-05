<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordResetTokenException;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Messages;
use PhpAuth\Example\NativePhp\PageFactory;

/**
 * Password recovery: request a reset link and choose a new password.
 */
final readonly class PasswordResetController
{
    private const string TITLE = 'Restablecer contraseña';

    public function __construct(
        private Container $container,
        private PageFactory $pages,
    ) {
    }

    public function showRequest(Request $request): Response
    {
        return $this->requestForm($request, null);
    }

    public function request(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        try {
            $this->container->passwordResetLimiter->consume('ip:password-reset:' . $request->clientIp());
            $this->container->auth->requestPasswordReset($request->post('email') ?? '');
        } catch (TooManyAttemptsException) {
            return $this->requestForm($request, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (InvalidEmailException) {
            return $this->requestForm($request, Messages::INVALID_EMAIL);
        }

        // The same answer whether the address exists or not.
        return Response::redirect('/login?reset-requested=1');
    }

    public function showComplete(Request $request): Response
    {
        return $this->completeForm($request, $request->query('token') ?? '', null);
    }

    public function complete(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $token = $request->post('token') ?? '';

        try {
            $this->container->auth->resetPassword($token, $request->post('new_password') ?? '');
        } catch (InvalidPasswordResetTokenException) {
            return $this->completeForm($request, '', Messages::INVALID_RESET_TOKEN);
        } catch (InvalidPasswordException) {
            return $this->completeForm($request, $token, Messages::WEAK_PASSWORD);
        }

        return Response::redirect('/login?password-reset=1');
    }

    private function requestForm(Request $request, ?string $error, int $status = 200): Response
    {
        return $this->pages->render($request, 'password-reset-request', [
            'title' => self::TITLE,
            'error' => $error,
        ], $status);
    }

    private function completeForm(Request $request, string $token, ?string $error): Response
    {
        return $this->pages->render($request, 'password-reset-complete', [
            'title' => 'Nueva contraseña',
            'token' => $token,
            'error' => $error,
        ]);
    }
}
