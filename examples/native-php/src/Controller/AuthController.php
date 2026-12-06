<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Core\Domain\Identity\InvalidEmailVerificationTokenException;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Messages;
use PhpAuth\Example\NativePhp\PageFactory;
use PhpAuth\Oidc\Provider\OidcProvider;

/**
 * Registration, login and logout.
 */
final readonly class AuthController
{
    public function __construct(
        private Container $container,
        private PageFactory $pages,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        return $this->loginForm($request, '', null);
    }

    public function login(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $email = $request->post('email') ?? '';
        $password = $request->post('password') ?? '';

        try {
            $this->container->loginLimiter->consume('ip:login:' . $request->clientIp());
            $result = $this->container->auth->login($email, $password);
        } catch (TooManyAttemptsException) {
            return $this->loginForm($request, $email, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (InvalidCredentialsException) {
            return $this->loginForm($request, $email, Messages::INVALID_CREDENTIALS);
        } catch (UserCannotAuthenticateException) {
            return $this->loginForm($request, $email, Messages::CANNOT_AUTHENTICATE);
        } catch (InvalidEmailException) {
            return $this->loginForm($request, $email, Messages::INVALID_EMAIL);
        }

        return Response::redirect('/profile')
            ->withCookie(Cookie::session(
                $this->container->config->sessionCookieName,
                $result->token->toString(),
                $request->secure(),
            ))
            ->withCookie($this->container->csrfGuard->rotate($request));
    }

    public function showRegister(Request $request): Response
    {
        return $this->registerForm($request, '', null);
    }

    public function register(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $email = $request->post('email') ?? '';

        try {
            $this->container->emailVerificationLimiter->consume('ip:register:' . $request->clientIp());
            $this->container->auth->startRegistration($email);
        } catch (TooManyAttemptsException) {
            return $this->registerForm($request, $email, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (InvalidEmailException) {
            return $this->registerForm($request, $email, Messages::INVALID_EMAIL);
        }

        // The same answer whether the address is new, pending or already registered.
        return Response::redirect('/login?verification-sent=1');
    }

    public function showCompleteRegistration(Request $request): Response
    {
        return $this->completeRegistrationForm($request, $request->query('token') ?? '', null);
    }

    public function completeRegistration(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $token = $request->post('token') ?? '';

        try {
            $this->container->auth->completeRegistration($token, $request->post('password') ?? '');
        } catch (InvalidEmailVerificationTokenException) {
            return $this->completeRegistrationForm($request, '', Messages::INVALID_VERIFICATION_TOKEN);
        } catch (InvalidPasswordException) {
            return $this->completeRegistrationForm($request, $token, Messages::WEAK_PASSWORD);
        }

        return Response::redirect('/login?registration-complete=1');
    }

    public function logout(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $name = $this->container->config->sessionCookieName;
        $this->container->auth->logout($request->cookie($name) ?? '');

        return Response::redirect('/login?logged-out=1')
            ->withCookie(Cookie::deletion($name, $request->secure()))
            ->withCookie($this->container->csrfGuard->deletionCookie($request->secure()));
    }

    private function loginForm(Request $request, string $email, ?string $error, int $status = 200): Response
    {
        return $this->pages->render($request, 'login', [
            'title' => 'Iniciar sesión',
            'error' => $error,
            'notice' => $this->notice($request),
            'email' => $email,
            'oidcProviders' => $this->providerIds(),
        ], $status);
    }

    private function registerForm(Request $request, string $email, ?string $error, int $status = 200): Response
    {
        return $this->pages->render($request, 'register', [
            'title' => 'Crear cuenta',
            'error' => $error,
            'email' => $email,
        ], $status);
    }

    private function completeRegistrationForm(Request $request, string $token, ?string $error): Response
    {
        return $this->pages->render($request, 'register-complete', [
            'title' => 'Activa tu cuenta',
            'token' => $token,
            'error' => $error,
        ]);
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

    private function notice(Request $request): ?string
    {
        if ($request->query('verification-sent') !== null) {
            return Messages::VERIFICATION_SENT;
        }

        if ($request->query('registration-complete') !== null) {
            return Messages::ACCOUNT_CREATED;
        }

        if ($request->query('logged-out') !== null) {
            return Messages::LOGGED_OUT;
        }

        if ($request->query('password-changed') !== null) {
            return Messages::PASSWORD_CHANGED;
        }

        if ($request->query('identity-unlinked') !== null) {
            return Messages::IDENTITY_UNLINKED;
        }

        if ($request->query('link-expired') !== null) {
            return Messages::LINK_EXPIRED;
        }

        if ($request->query('reset-requested') !== null) {
            return Messages::RESET_REQUESTED;
        }

        if ($request->query('password-reset') !== null) {
            return Messages::PASSWORD_RESET_DONE;
        }

        return null;
    }
}
