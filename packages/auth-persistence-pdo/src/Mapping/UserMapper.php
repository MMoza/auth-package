<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use ValueError;

final class UserMapper
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function toDomain(array $row): User
    {
        $values = new Row($row);

        try {
            return User::reconstitute(
                UserId::fromString($values->uuid('id')),
                Email::fromString($values->string('email')),
                UserStatus::from($values->string('status')),
                $values->dateTime('created_at'),
                $values->dateTime('updated_at'),
            );
        } catch (InvalidArgumentException | ValueError $exception) {
            throw new MappingException('The user row could not be mapped.', 0, $exception);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function toRow(User $user): array
    {
        return [
            'id' => UuidCodec::toBinary($user->id()->toString()),
            'email' => $user->email()->toString(),
            'status' => $user->status()->value,
            'created_at' => DateTimeCodec::toDatabase($user->createdAt()),
            'updated_at' => DateTimeCodec::toDatabase($user->updatedAt()),
        ];
    }
}
