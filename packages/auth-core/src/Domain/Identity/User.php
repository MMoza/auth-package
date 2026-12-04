<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Shared\InvalidTimestampException;

/**
 * Local identity of a person.
 *
 * The identifier and the email are immutable. Status changes happen only
 * through disable() and enable().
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

    public function disable(DateTimeImmutable $now): void
    {
        $this->changeStatus(UserStatus::Disabled, $now);
    }

    public function enable(DateTimeImmutable $now): void
    {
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
