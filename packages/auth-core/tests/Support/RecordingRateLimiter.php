<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use Throwable;

final class RecordingRateLimiter implements RateLimiterInterface
{
    /** @var list<string> */
    private array $keys = [];

    public function __construct(private readonly ?Throwable $failure = null)
    {
    }

    public function consume(string $key): void
    {
        $this->keys[] = $key;

        if ($this->failure !== null) {
            throw $this->failure;
        }
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return $this->keys;
    }
}
