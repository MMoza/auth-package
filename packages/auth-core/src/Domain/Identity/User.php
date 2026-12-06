<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;

/**
 * Local identity of a person.
 *
 * The identifier and the email are immutable. Status changes happen only
 * through verifyEmail(), disable() and enable().
 */
final class User
{
    private function __construct(
        private readonly UserId $id,
        private readonly Email $email,
        private UserStatus $status,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {
        if ($updatedAt < $createdAt) {
            throw new InvalidTimestampException('updatedAt must not be earlier than createdAt.');
        }
    }

    public static function register(UserId $id, Email $email, DateTimeImmutable $now): self
    {
        return new self($id, $email, UserStatus::Active, $now, $now);
    }

    /**
     * Registers a user whose email address still has to be verified. The user
     * cannot authenticate until verifyEmail() is called (ADR 0023).
     */
    public static function registerPending(UserId $id, Email $email, DateTimeImmutable $now): self
    {
        return new self($id, $email, UserStatus::PendingVerification, $now, $now);
    }

    /**
     * Rebuilds a user from persisted data. The invariants are validated again.
     */
    public static function reconstitute(
        UserId $id,
        Email $email,
        UserStatus $status,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
    ): self {
        return new self($id, $email, $status, $createdAt, $updatedAt);
    }

    public function id(): UserId
    {
        return $this->id;
    }

    public function email(): Email
    {
        return $this->email;
    }

    public function status(): UserStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function canAuthenticate(): bool
    {
        return $this->status->canAuthenticate();
    }

    public function verifyEmail(DateTimeImmutable $now): void
    {
        if ($this->status !== UserStatus::PendingVerification) {
            throw new InvalidUserStatusTransitionException('Only a user pending verification can be verified.');
        }

        $this->changeStatus(UserStatus::Active, $now);
    }

    public function disable(DateTimeImmutable $now): void
    {
        $this->changeStatus(UserStatus::Disabled, $now);
    }

    public function enable(DateTimeImmutable $now): void
    {
        if ($this->status !== UserStatus::Disabled) {
            throw new InvalidUserStatusTransitionException('Only a disabled user can be enabled.');
        }

        $this->changeStatus(UserStatus::Active, $now);
    }

    private function changeStatus(UserStatus $status, DateTimeImmutable $now): void
    {
        if ($now < $this->createdAt) {
            throw new InvalidTimestampException('The status change instant must not be earlier than createdAt.');
        }

        $this->status = $status;
        $this->updatedAt = $now;
    }
}
