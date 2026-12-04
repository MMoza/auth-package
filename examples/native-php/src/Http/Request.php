<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Http;

/**
 * Read-only view of the incoming HTTP request.
 *
 * The client IP is taken from REMOTE_ADDR only: forwarded headers can be
 * spoofed unless the application runs behind a trusted proxy.
 */
final readonly class Request
{
    /**
     * @param array<array-key, mixed> $cookies
     * @param array<array-key, mixed> $post
     * @param array<array-key, mixed> $query
     */
    public function __construct(
        private string $method,
        private string $path,
        private array $cookies,
        private array $post,
        private array $query,
        private bool $secure,
        private string $clientIp,
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? null;
        $path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;
        $method = $_SERVER['REQUEST_METHOD'] ?? null;
        $https = $_SERVER['HTTPS'] ?? null;
        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        return new self(
            is_string($method) ? strtoupper($method) : 'GET',
            is_string($path) && $path !== '' ? $path : '/',
            $_COOKIE,
            $_POST,
            $_GET,
            is_string($https) && $https !== '' && $https !== 'off',
            is_string($remoteAddress) ? $remoteAddress : '',
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function secure(): bool
    {
        return $this->secure;
    }

    public function clientIp(): string
    {
        return $this->clientIp;
    }

    public function cookie(string $name): ?string
    {
        $value = $this->cookies[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    public function post(string $name): ?string
    {
        $value = $this->post[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    public function query(string $name): ?string
    {
        $value = $this->query[$name] ?? null;

        return is_string($value) ? $value : null;
    }
}
