<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use InvalidArgumentException;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;
use PhpAuth\Core\Domain\Identity\UserId;
use ValueError;

final class PasswordResetRequestMapper
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function toDomain(array $row): PasswordResetRequest
    {
        $values = new Row($row);

        try {
            return PasswordResetRequest::reconstitute(
                UserId::fromString($values->uuid('user_id')),
                HashedPasswordResetToken::fromString($values->string('token_hash')),
                $values->dateTime('requested_at'),
                $values->dateTime('expires_at'),
            );
        } catch (InvalidArgumentException | ValueError $exception) {
            throw new MappingException('The password reset request row could not be mapped.', 0, $exception);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function toRow(PasswordResetRequest $request): array
    {
        return [
            'user_id' => UuidCodec::toBinary($request->userId()->toString()),
            'token_hash' => $request->tokenHash()->toString(),
            'requested_at' => DateTimeCodec::toDatabase($request->requestedAt()),
            'expires_at' => DateTimeCodec::toDatabase($request->expiresAt()),
        ];
    }
}
