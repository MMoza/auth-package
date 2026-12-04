<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Http;

/**
 * Response built by the controllers. Only the kernel writes headers and body,
 * so everything else stays testable.
 */
final readonly class Response
{
    /**
     * @param list<string> $headers
     * @param list<Cookie> $cookies
     */
    private function __construct(
        public int $status,
        public string $body,
        public array $headers,
        public array $cookies,
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($status, $body, ['Content-Type: text/html; charset=utf-8'], []);
    }

    /**
     * Redirect after a POST, so that a reload does not repeat the request.
     */
    public static function redirect(string $location): self
    {
        return new self(303, '', ['Location: ' . $location], []);
    }

    public function withCookie(Cookie $cookie): self
    {
        return new self($this->status, $this->body, $this->headers, [...$this->cookies, $cookie]);
    }

    /**
     * @param list<string> $headers
     */
    public function withHeaders(array $headers): self
    {
        return new self($this->status, $this->body, [...$this->headers, ...$headers], $this->cookies);
    }
}
