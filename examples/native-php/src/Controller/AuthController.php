<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Login\LoginUserRequest;
use PhpAuth\Core\Application\Logout\LogoutUserRequest;
use PhpAuth\Core\Application\Register\RegisterUserRequest;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Messages;
use PhpAuth\Example\NativePhp\PageFactory;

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
            $result = $this->container->loginUser->execute(new LoginUserRequest($email, $password));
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
        $password = $request->post('password') ?? '';

        try {
            $this->container->registerLimiter->consume('ip:register:' . $request->clientIp());
            $this->container->registerUser->execute(new RegisterUserRequest($email, $password));
        } catch (TooManyAttemptsException) {
            return $this->registerForm($request, $email, Messages::TOO_MANY_ATTEMPTS, 429);
        } catch (DuplicateEmailException) {
            return $this->registerForm($request, $email, Messages::REGISTRATION_FAILED);
        } catch (InvalidEmailException) {
            return $this->registerForm($request, $email, Messages::INVALID_EMAIL);
        } catch (InvalidPasswordException) {
            return $this->registerForm($request, $email, Messages::WEAK_PASSWORD);
        }

        return Response::redirect('/login?registered=1');
    }

    public function logout(Request $request): Response
    {
        if (!$this->container->csrfGuard->isValid($request)) {
            return $this->pages->invalidCsrf();
        }

        $name = $this->container->config->sessionCookieName;
        $this->container->logoutUser->execute(new LogoutUserRequest($request->cookie($name) ?? ''));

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

    /**
     * @return list<string>
     */
    private function providerIds(): array
    {
        return array_map(
            static fn (\PhpAuth\Oidc\Provider\OidcProvider $provider): string => $provider->id->toString(),
            $this->container->config->oidcProviders,
        );
    }

    private function notice(Request $request): ?string
    {
        if ($request->query('registered') !== null) {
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

        return null;
    }
}
