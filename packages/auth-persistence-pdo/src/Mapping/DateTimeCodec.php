<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Converts instants between the domain and DATETIME(6) columns, always in UTC
 * (ADR 0012).
 */
final class DateTimeCodec
{
    private const string FORMAT = 'Y-m-d H:i:s.u';

    public static function toDatabase(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
    }

    public static function fromDatabase(string $value): DateTimeImmutable
    {
        $utc = new DateTimeZone('UTC');

        $dateTime = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $value, $utc);

        if ($dateTime === false) {
            $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $utc);
        }

        if ($dateTime === false) {
            throw new MappingException('The value is not a valid database datetime.');
        }

        return $dateTime;
    }
}
