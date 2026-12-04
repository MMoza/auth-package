<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Security;

use InvalidArgumentException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Contracts\Clock\ClockInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use RuntimeException;

/**
 * Fixed window rate limiter that keeps its state in files.
 *
 * It is enough for the example: the state survives between requests and the
 * file lock prevents lost updates. A real deployment should use a shared store
 * such as Redis or APCu.
 */
final class FileRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private readonly string $directory,
        private readonly int $maxAttempts,
        private readonly int $windowSeconds,
        private readonly ClockInterface $clock,
    ) {
        if ($maxAttempts < 1 || $windowSeconds < 1) {
            throw new InvalidArgumentException('The rate limit must allow at least one attempt per window.');
        }
    }

    public function consume(string $key): void
    {
        $handle = $this->open($this->fileFor($key));

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('The rate limit state could not be locked.');
            }

            $now = $this->clock->now()->getTimestamp();
            $state = $this->read($handle);

            if ($state === null || $now - $state['start'] >= $this->windowSeconds) {
                $state = ['start' => $now, 'count' => 0];
            }

            if ($state['count'] >= $this->maxAttempts) {
                throw new TooManyAttemptsException('Too many attempts.');
            }

            $state['count']++;
            $this->write($handle, $state);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function fileFor(string $key): string
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o700, true) && !is_dir($this->directory)) {
            throw new RuntimeException(sprintf('The rate limit directory "%s" could not be created.', $this->directory));
        }

        // The key is hashed so that it never reaches the file system as is.
        return $this->directory . '/' . hash('sha256', $key) . '.json';
    }

    /**
     * @return resource
     */
    private function open(string $file)
    {
        $handle = fopen($file, 'c+');

        if ($handle === false) {
            throw new RuntimeException(sprintf('The rate limit file "%s" could not be opened.', $file));
        }

        return $handle;
    }

    /**
     * @param resource $handle
     *
     * @return array{start: int, count: int}|null
     */
    private function read($handle): ?array
    {
        rewind($handle);
        $contents = stream_get_contents($handle);

        if ($contents === false || $contents === '') {
            return null;
        }

        $decoded = json_decode($contents, true);

        if (!is_array($decoded) || !is_int($decoded['start'] ?? null) || !is_int($decoded['count'] ?? null)) {
            return null;
        }

        return ['start' => $decoded['start'], 'count' => $decoded['count']];
    }

    /**
     * @param resource $handle
     * @param array{start: int, count: int} $state
     */
    private function write($handle, array $state): void
    {
        $encoded = json_encode($state);

        if ($encoded === false) {
            throw new RuntimeException('The rate limit state could not be encoded.');
        }

        rewind($handle);

        if (!ftruncate($handle, 0) || fwrite($handle, $encoded) === false || !fflush($handle)) {
            throw new RuntimeException('The rate limit state could not be written.');
        }
    }
}
