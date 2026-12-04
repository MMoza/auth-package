<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit\Mapping;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Persistence\Pdo\Mapping\DateTimeCodec;
use PhpAuth\Persistence\Pdo\Mapping\MappingException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DateTimeCodec::class)]
final class DateTimeCodecTest extends TestCase
{
    public function testFormatsInUtcWithMicroseconds(): void
    {
        $value = new DateTimeImmutable('2026-12-04 11:00:00.123456', new DateTimeZone('Europe/Madrid'));

        self::assertSame('2026-12-04 10:00:00.123456', DateTimeCodec::toDatabase($value));
    }

    public function testParsesValueWithMicroseconds(): void
    {
        $value = DateTimeCodec::fromDatabase('2026-12-04 10:00:00.123456');

        self::assertSame('2026-12-04 10:00:00.123456', $value->format('Y-m-d H:i:s.u'));
        self::assertSame('UTC', $value->format('e'));
    }

    public function testParsesValueWithoutMicroseconds(): void
    {
        $value = DateTimeCodec::fromDatabase('2026-12-04 10:00:00');

        self::assertSame('2026-12-04 10:00:00.000000', $value->format('Y-m-d H:i:s.u'));
    }

    public function testRoundTripKeepsTheInstant(): void
    {
        $value = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));

        self::assertEquals($value, DateTimeCodec::fromDatabase(DateTimeCodec::toDatabase($value)));
    }

    public function testRejectsInvalidValue(): void
    {
        $this->expectException(MappingException::class);

        DateTimeCodec::fromDatabase('not a datetime');
    }
}
