<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use PhpAuth\Example\NativePhp\Controller\AuthController;
use PhpAuth\Example\NativePhp\Controller\HomeController;
use PhpAuth\Example\NativePhp\Controller\OidcController;
use PhpAuth\Example\NativePhp\Controller\PasswordResetController;
use PhpAuth\Example\NativePhp\Controller\ProfileController;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Http\SecurityHeaders;
use Throwable;

/**
 * Front controller: validates the session, routes the request and writes the
 * response. It is the only place that touches header() and echo.
 */
final readonly class Kernel
{
    private const string PROVIDER_ROUTE = '#^/oidc/([a-z0-9][a-z0-9_-]*)(/callback)?$#';

    public function __construct(private Container $container)
    {
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->route($request);
        } catch (Throwable $exception) {
            error_log($exception::class . ': ' . $exception->getMessage());

            $response = Response::html($this->container->pages->renderError(Messages::UNEXPECTED_ERROR), 500);
        }

        return $response->withHeaders(SecurityHeaders::for($request->secure()));
    }

    public function send(Response $response): void
    {
        http_response_code($response->status);

        foreach ($response->headers as $header) {
            header($header);
        }

        foreach ($response->cookies as $cookie) {
            // replace must be false: header() would otherwise drop the cookies
            // set before this one.
            header('Set-Cookie: ' . $cookie->toHeaderLine(), false);
        }

        echo $response->body;
    }

    private function route(Request $request): Response
    {
        $auth = new AuthController($this->container, $this->container->pages);
        $home = new HomeController($this->container->pages);
        $profile = new ProfileController($this->container, $this->container->pages);
        $oidc = new OidcController($this->container, $this->container->pages);
        $passwordReset = new PasswordResetController($this->container, $this->container->pages);

        $session = $this->container->auth->validateSession(
            $request->cookie($this->container->config->sessionCookieName) ?? '',
        );

        if ($request->method() === 'GET' && preg_match(self::PROVIDER_ROUTE, $request->path(), $matches) === 1) {
            return ($matches[2] ?? '') === '/callback'
                ? $oidc->callback($request, $matches[1], $session)
                : $oidc->start($request, $matches[1]);
        }

        return match ($request->method() . ' ' . $request->path()) {
            'GET /' => $home->show($request, $session !== null),
            'GET /login' => $auth->showLogin($request),
            'POST /login' => $auth->login($request),
            'GET /register' => $auth->showRegister($request),
            'POST /register' => $auth->register($request),
            'GET /register/complete' => $auth->showCompleteRegistration($request),
            'POST /register/complete' => $auth->completeRegistration($request),
            'POST /logout' => $auth->logout($request),
            'GET /password-reset' => $passwordReset->showRequest($request),
            'POST /password-reset' => $passwordReset->request($request),
            'GET /password-reset/complete' => $passwordReset->showComplete($request),
            'POST /password-reset/complete' => $passwordReset->complete($request),
            'GET /profile' => $session === null
                ? Response::redirect('/login')
                : $profile->show($request, $session),
            'GET /profile/password' => $session === null
                ? Response::redirect('/login')
                : $profile->showChangePassword($request),
            'POST /profile/password' => $session === null
                ? Response::redirect('/login')
                : $profile->changePassword($request, $session),
            'POST /profile/identities/link' => $session === null
                ? Response::redirect('/login')
                : $profile->beginLink($request, $session),
            'POST /profile/identities/unlink' => $session === null
                ? Response::redirect('/login')
                : $profile->unlink($request, $session),
            'POST /profile/password/setup' => $session === null
                ? Response::redirect('/login')
                : $profile->beginPasswordSetup($request, $session),
            'POST /profile/password/set' => $session === null
                ? Response::redirect('/login')
                : $profile->setLocalPassword($request, $session),
            default => Response::html($this->container->pages->renderError(Messages::NOT_FOUND), 404),
        };
    }
}
