<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\Security\CsrfGuard;

/**
 * Builds HTML responses, embedding the CSRF token in every form.
 */
final readonly class PageFactory
{
    public function __construct(
        private View $view,
        private CsrfGuard $csrf,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(Request $request, string $template, array $data, int $status = 200): Response
    {
        $token = $this->csrf->tokenFor($request);
        $response = Response::html($this->view->render($template, $data + ['csrfToken' => $token]), $status);

        if (!$this->csrf->needsCookie($request)) {
            return $response;
        }

        return $response->withCookie($this->csrf->cookie($token, $request->secure()));
    }

    public function renderError(string $message): string
    {
        return $this->view->render('error', [
            'title' => 'Aviso',
            'message' => $message,
        ]);
    }

    public function invalidCsrf(): Response
    {
        return Response::html(
            $this->view->render('error', [
                'title' => 'Solicitud no válida',
                'message' => 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.',
            ]),
            403,
        );
    }
}
