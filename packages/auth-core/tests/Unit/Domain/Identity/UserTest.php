<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\InvalidUserStatusTransitionException;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(User::class)]
final class UserTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private DateTimeImmutable $createdAt;

    protected function setUp(): void
    {
        $this->createdAt = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    public function testRegisterCreatesActiveUser(): void
    {
        $user = User::register($this->userId(), $this->email(), $this->createdAt);

        self::assertTrue($user->id()->equals($this->userId()));
        self::assertTrue($user->email()->equals($this->email()));
        self::assertSame(UserStatus::Active, $user->status());
        self::assertEquals($this->createdAt, $user->createdAt());
        self::assertEquals($this->createdAt, $user->updatedAt());
        self::assertTrue($user->canAuthenticate());
    }

    public function testRegisterPendingCreatesAUserThatCannotAuthenticate(): void
    {
        $user = User::registerPending($this->userId(), $this->email(), $this->createdAt);

        self::assertSame(UserStatus::PendingVerification, $user->status());
        self::assertFalse($user->canAuthenticate());
        self::assertTrue($user->status()->isPendingVerification());
    }

    public function testVerifyEmailActivatesAPendingUser(): void
    {
        $user = User::registerPending($this->userId(), $this->email(), $this->createdAt);
        $verifiedAt = $this->createdAt->modify('+1 hour');

        $user->verifyEmail($verifiedAt);

        self::assertSame(UserStatus::Active, $user->status());
        self::assertTrue($user->canAuthenticate());
        self::assertEquals($verifiedAt, $user->updatedAt());
        self::assertEquals($this->createdAt, $user->createdAt());
    }

    public function testVerifyEmailRejectsAUserThatIsNotPending(): void
    {
        $user = User::register($this->userId(), $this->email(), $this->createdAt);

        $this->expectException(InvalidUserStatusTransitionException::class);

        $user->verifyEmail($this->createdAt->modify('+1 hour'));
    }

    public function testDisablePreventsAuthentication(): void
    {
        $user = User::register($this->userId(), $this->email(), $this->createdAt);
        $disabledAt = $this->createdAt->modify('+1 hour');

        $user->disable($disabledAt);

        self::assertSame(UserStatus::Disabled, $user->status());
        self::assertFalse($user->canAuthenticate());
        self::assertEquals($disabledAt, $user->updatedAt());
        self::assertEquals($this->createdAt, $user->createdAt());
    }

    public function testEnableRestoresAuthentication(): void
    {
        $user = User::register($this->userId(), $this->email(), $this->createdAt);
        $user->disable($this->createdAt->modify('+1 hour'));

        $user->enable($this->createdAt->modify('+2 hours'));

        self::assertSame(UserStatus::Active, $user->status());
        self::assertTrue($user->canAuthenticate());
    }

    public function testEnableRejectsAUserThatIsNotDisabled(): void
    {
        $user = User::registerPending($this->userId(), $this->email(), $this->createdAt);

        $this->expectException(InvalidUserStatusTransitionException::class);

        $user->enable($this->createdAt->modify('+1 hour'));
    }

    public function testStatusChangeRejectsInstantEarlierThanCreation(): void
    {
        $user = User::register($this->userId(), $this->email(), $this->createdAt);

        $this->expectException(InvalidTimestampException::class);

        $user->disable($this->createdAt->modify('-1 second'));
    }

    public function testReconstitutePreservesState(): void
    {
        $updatedAt = $this->createdAt->modify('+3 hours');

        $user = User::reconstitute($this->userId(), $this->email(), UserStatus::Disabled, $this->createdAt, $updatedAt);

        self::assertSame(UserStatus::Disabled, $user->status());
        self::assertEquals($this->createdAt, $user->createdAt());
        self::assertEquals($updatedAt, $user->updatedAt());
    }

    public function testReconstituteRejectsUpdatedAtEarlierThanCreatedAt(): void
    {
        $this->expectException(InvalidTimestampException::class);

        User::reconstitute(
            $this->userId(),
            $this->email(),
            UserStatus::Active,
            $this->createdAt,
            $this->createdAt->modify('-1 second'),
        );
    }

    private function userId(): UserId
    {
        return UserId::fromString(self::USER_ID);
    }

    private function email(): Email
    {
        return Email::fromString('user@example.com');
    }
}
