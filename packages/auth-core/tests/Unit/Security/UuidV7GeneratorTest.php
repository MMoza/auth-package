<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Security;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Shared\UuidV7;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UuidV7Generator::class)]
final class UuidV7GeneratorTest extends TestCase
{
    private const string INSTANT = '2026-12-04 10:00:00.123456';

    public function testGeneratesValidUuidV7(): void
    {
        $uuid = $this->generator()->generate();

        self::assertSame($uuid, UuidV7::fromString($uuid)->toString());
    }

    public function testSetsVersionAndVariantBits(): void
    {
        $uuid = $this->generator()->generate();

        self::assertSame('7', $uuid[14]);
        self::assertContains($uuid[19], ['8', '9', 'a', 'b']);
    }

    public function testEncodesClockTimestampInMilliseconds(): void
    {
        $instant = $this->instant();

        $uuid = (new UuidV7Generator(new FrozenClock($instant)))->generate();

        $timestampHex = str_replace('-', '', substr($uuid, 0, 13));

        self::assertSame((int) $instant->format('Uv'), (int) hexdec($timestampHex));
    }

    public function testIdentifiersAreUnique(): void
    {
        $generator = $this->generator();

        $identifiers = [];
        for ($i = 0; $i < 1000; $i++) {
            $identifiers[] = $generator->generate();
        }

        self::assertCount(1000, array_unique($identifiers));
    }

    public function testIdentifiersIncreaseWithinTheSameMillisecond(): void
    {
        $generator = $this->generator();

        $first = $generator->generate();
        $second = $generator->generate();

        self::assertGreaterThan($first, $second);
    }

    public function testIdentifiersDoNotDecreaseWhenClockStepsBackwards(): void
    {
        $clock = new FrozenClock($this->instant());
        $generator = new UuidV7Generator($clock);
        $first = $generator->generate();

        $clock->set($this->instant()->modify('-5 seconds'));
        $second = $generator->generate();

        self::assertGreaterThan($first, $second);
        self::assertSame((int) $this->instant()->format('Uv'), (int) hexdec(str_replace('-', '', substr($second, 0, 13))));
    }

    public function testIdentifiersKeepOrderWhenCounterOverflows(): void
    {
        $generator = $this->generator();

        $previous = $generator->generate();
        for ($i = 0; $i < 4100; $i++) {
            $current = $generator->generate();

            self::assertGreaterThan($previous, $current);
            self::assertSame($current, UuidV7::fromString($current)->toString());

            $previous = $current;
        }
    }

    private function generator(): UuidV7Generator
    {
        return new UuidV7Generator(new FrozenClock($this->instant()));
    }

    private function instant(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::INSTANT, new DateTimeZone('UTC'));
    }
}
