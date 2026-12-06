<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\PurgeExpiredPasswordResetRequests;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\PurgeExpiredPasswordResetRequests\PurgeExpiredPasswordResetRequests;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryPasswordResetRequestRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PurgeExpiredPasswordResetRequests::class)]
final class PurgeExpiredPasswordResetRequestsTest extends TestCase
{
    private FrozenClock $clock;

    private InMemoryPasswordResetRequestRepository $requests;

    private PurgeExpiredPasswordResetRequests $purge;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->requests = new InMemoryPasswordResetRequestRepository();
        $this->purge = new PurgeExpiredPasswordResetRequests($this->requests, $this->clock);
    }

    public function testDeletesTheRequestsThatHaveExpired(): void
    {
        $this->addRequest();

        $this->clock->set($this->clock->now()->modify('+31 minutes'));
        $deleted = $this->purge->execute();

        self::assertSame(1, $deleted);
        self::assertSame([], $this->requests->all());
    }

    public function testKeepsTheRequestsThatCanStillBeUsed(): void
    {
        $request = $this->addRequest();

        $this->clock->set($this->clock->now()->modify('+29 minutes'));
        $deleted = $this->purge->execute();

        self::assertSame(0, $deleted);
        self::assertSame([$request], $this->requests->all());
    }

    private function addRequest(): PasswordResetRequest
    {
        $request = PasswordResetRequest::create(
            UserId::fromString('0193a5f0-0000-7000-8000-000000000001'),
            HashedPasswordResetToken::fromToken(PasswordResetToken::generate()),
            $this->clock->now(),
            PasswordResetPolicy::default(),
        );
        $this->requests->add($request);

        return $request;
    }
}
