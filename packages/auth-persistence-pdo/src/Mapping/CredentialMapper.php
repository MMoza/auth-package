<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use InvalidArgumentException;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Identity\UserId;
use ValueError;

final class CredentialMapper
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function toDomain(array $row): Credential
    {
        $values = new Row($row);

        try {
            return Credential::reconstitute(
                CredentialId::fromString($values->uuid('id')),
                UserId::fromString($values->uuid('user_id')),
                HashedPassword::fromString($values->string('password_hash')),
                $values->dateTime('created_at'),
                $values->dateTime('updated_at'),
            );
        } catch (InvalidArgumentException | ValueError $exception) {
            throw new MappingException('The credential row could not be mapped.', 0, $exception);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function toRow(Credential $credential): array
    {
        return [
            'id' => UuidCodec::toBinary($credential->id()->toString()),
            'user_id' => UuidCodec::toBinary($credential->userId()->toString()),
            'password_hash' => $credential->passwordHash()->toString(),
            'created_at' => DateTimeCodec::toDatabase($credential->createdAt()),
            'updated_at' => DateTimeCodec::toDatabase($credential->updatedAt()),
        ];
    }
}
