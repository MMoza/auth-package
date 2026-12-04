<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit\Mapping;

use PhpAuth\Persistence\Pdo\Mapping\MappingException;
use PhpAuth\Persistence\Pdo\Mapping\Row;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Row::class)]
final class RowTest extends TestCase
{
    private const string UUID = '0193a5f0-1234-7abc-8def-0123456789ab';

    public function testReadsTypedColumns(): void
    {
        $row = new Row([
            'email' => 'user@example.com',
            'revoked_at' => null,
            'id' => UuidCodec::toBinary(self::UUID),
            'created_at' => '2026-12-04 10:00:00.123456',
        ]);

        self::assertSame('user@example.com', $row->string('email'));
        self::assertNull($row->nullableString('revoked_at'));
        self::assertSame(self::UUID, $row->uuid('id'));
        self::assertSame('2026-12-04 10:00:00.123456', $row->dateTime('created_at')->format('Y-m-d H:i:s.u'));
        self::assertNull($row->nullableDateTime('revoked_at'));
    }

    public function testRejectsMissingColumn(): void
    {
        $this->expectException(MappingException::class);

        (new Row([]))->string('email');
    }

    public function testRejectsNullInNonNullableColumn(): void
    {
        $this->expectException(MappingException::class);

        (new Row(['email' => null]))->string('email');
    }

    public function testRejectsValueOfWrongType(): void
    {
        $this->expectException(MappingException::class);

        (new Row(['email' => 42]))->string('email');
    }

    public function testRejectsBinaryValueThatIsNotUuidV7(): void
    {
        $this->expectException(MappingException::class);

        (new Row(['id' => str_repeat("\xFF", 16)]))->uuid('id');
    }
}
