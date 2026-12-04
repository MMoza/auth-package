<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use PhpAuth\Core\Application\ValidateSession\ValidateSessionRequest;
use PhpAuth\Example\NativePhp\Controller\AuthController;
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
    public function __construct(private Container $container)
    {
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->route($request);
        } catch (Throwable $exception) {
            error_log($exception::class . ': ' . $exception->getMessage());

            $response = Response::html($this->errorPage(Messages::UNEXPECTED_ERROR), 500);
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
        $profile = new ProfileController($this->container, $this->container->pages);

        $session = $this->container->validateSession->execute(new ValidateSessionRequest(
            $request->cookie($this->container->config->sessionCookieName) ?? '',
        ));

        return match ($request->method() . ' ' . $request->path()) {
            'GET /' => Response::redirect($session === null ? '/login' : '/profile'),
            'GET /login' => $auth->showLogin($request),
            'POST /login' => $auth->login($request),
            'GET /register' => $auth->showRegister($request),
            'POST /register' => $auth->register($request),
            'POST /logout' => $auth->logout($request),
            'GET /profile' => $session === null
                ? Response::redirect('/login')
                : $profile->show($request, $session),
            'GET /profile/password' => $session === null
                ? Response::redirect('/login')
                : $profile->showChangePassword($request),
            'POST /profile/password' => $session === null
                ? Response::redirect('/login')
                : $profile->changePassword($request, $session),
            default => Response::html($this->errorPage(Messages::NOT_FOUND), 404),
        };
    }

    private function errorPage(string $message): string
    {
        return $this->container->pages->renderError($message);
    }
}
