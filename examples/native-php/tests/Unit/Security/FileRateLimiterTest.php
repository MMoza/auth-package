<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Tests\Unit\Security;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Example\NativePhp\Security\FileRateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FileRateLimiter::class)]
final class FileRateLimiterTest extends TestCase
{
    private string $directory;

    private FrozenClock $clock;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/php-auth-example-' . bin2hex(random_bytes(8));
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }

        $files = glob($this->directory . '/*');

        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function testAllowsAttemptsUpToTheLimit(): void
    {
        $limiter = $this->limiter(3, 300);

        $limiter->consume('login:user@example.com');
        $limiter->consume('login:user@example.com');
        $limiter->consume('login:user@example.com');

        $this->expectException(TooManyAttemptsException::class);

        $limiter->consume('login:user@example.com');
    }

    public function testKeysAreIndependent(): void
    {
        $limiter = $this->limiter(1, 300);
        $limiter->consume('login:user@example.com');

        $limiter->consume('login:other@example.com');

        $this->expectException(TooManyAttemptsException::class);

        $limiter->consume('login:user@example.com');
    }

    public function testWindowResetsAfterItElapses(): void
    {
        $limiter = $this->limiter(1, 300);
        $limiter->consume('login:user@example.com');

        $this->clock->set($this->clock->now()->modify('+300 seconds'));
        $limiter->consume('login:user@example.com');

        $this->expectException(TooManyAttemptsException::class);

        $limiter->consume('login:user@example.com');
    }

    public function testCreatesTheDirectoryOnDemand(): void
    {
        self::assertDirectoryDoesNotExist($this->directory);

        $this->limiter(1, 300)->consume('login:user@example.com');

        self::assertDirectoryExists($this->directory);
    }

    public function testStateSurvivesBetweenInstances(): void
    {
        $this->limiter(1, 300)->consume('login:user@example.com');

        $this->expectException(TooManyAttemptsException::class);

        $this->limiter(1, 300)->consume('login:user@example.com');
    }

    public function testRejectsInvalidConfiguration(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->limiter(0, 300);
    }

    private function limiter(int $maxAttempts, int $windowSeconds): FileRateLimiter
    {
        return new FileRateLimiter($this->directory, $maxAttempts, $windowSeconds, $this->clock);
    }
}
