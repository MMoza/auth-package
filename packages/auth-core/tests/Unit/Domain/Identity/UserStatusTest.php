<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use PhpAuth\Core\Domain\Identity\UserStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserStatus::class)]
final class UserStatusTest extends TestCase
{
    public function testActiveUserCanAuthenticate(): void
    {
        self::assertTrue(UserStatus::Active->canAuthenticate());
    }

    public function testDisabledUserCannotAuthenticate(): void
    {
        self::assertFalse(UserStatus::Disabled->canAuthenticate());
    }

    public function testUserPendingVerificationCannotAuthenticate(): void
    {
        self::assertFalse(UserStatus::PendingVerification->canAuthenticate());
        self::assertTrue(UserStatus::PendingVerification->isPendingVerification());
    }

    public function testPersistedValues(): void
    {
        self::assertSame('active', UserStatus::Active->value);
        self::assertSame('disabled', UserStatus::Disabled->value);
        self::assertSame('pending-verification', UserStatus::PendingVerification->value);
    }
}
