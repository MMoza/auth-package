<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionId;
use ValueError;

final class SessionMapper
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function toDomain(array $row): Session
    {
        $values = new Row($row);

        try {
            return Session::reconstitute(
                SessionId::fromString($values->uuid('id')),
                UserId::fromString($values->uuid('user_id')),
                HashedSessionToken::fromString($values->string('token_hash')),
                $values->dateTime('created_at'),
                $values->dateTime('last_activity_at'),
                $values->dateTime('expires_at'),
                $values->nullableDateTime('revoked_at'),
            );
        } catch (InvalidArgumentException | ValueError $exception) {
            throw new MappingException('The session row could not be mapped.', 0, $exception);
        }
    }

    /**
     * @return array<string, string|null>
     */
    public static function toRow(Session $session): array
    {
        return [
            'id' => UuidCodec::toBinary($session->id()->toString()),
            'user_id' => UuidCodec::toBinary($session->userId()->toString()),
            'token_hash' => $session->tokenHash()->toString(),
            'created_at' => DateTimeCodec::toDatabase($session->createdAt()),
            'last_activity_at' => DateTimeCodec::toDatabase($session->lastActivityAt()),
            'expires_at' => DateTimeCodec::toDatabase($session->expiresAt()),
            'revoked_at' => $session->revokedAt() === null
                ? null
                : DateTimeCodec::toDatabase($session->revokedAt()),
        ];
    }
}
