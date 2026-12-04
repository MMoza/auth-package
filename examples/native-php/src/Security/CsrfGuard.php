<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Security;

use PhpAuth\Example\NativePhp\Http\Cookie;
use PhpAuth\Example\NativePhp\Http\Request;

/**
 * Connects the CSRF token with the request and the cookie that carries it.
 */
final readonly class CsrfGuard
{
    public function __construct(
        private CsrfToken $tokens,
        private string $cookieName,
    ) {
    }

    public function isValid(Request $request): bool
    {
        return $this->tokens->matches($request->cookie($this->cookieName), $request->post('_csrf'));
    }

    /**
     * Token to embed in a form: the stored one, or a new one when there is none.
     */
    public function tokenFor(Request $request): string
    {
        return $this->current($request) ?? $this->tokens->generate();
    }

    public function needsCookie(Request $request): bool
    {
        return $this->current($request) === null;
    }

    public function cookie(string $token, bool $secure): Cookie
    {
        return Cookie::session($this->cookieName, $token, $secure);
    }

    public function deletionCookie(bool $secure): Cookie
    {
        return Cookie::deletion($this->cookieName, $secure);
    }

    public function rotate(Request $request): Cookie
    {
        return $this->cookie($this->tokens->generate(), $request->secure());
    }

    private function current(Request $request): ?string
    {
        return $this->tokens->current($request->cookie($this->cookieName));
    }
}
