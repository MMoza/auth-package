<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PlainPassword::class)]
final class PlainPasswordTest extends TestCase
{
    public function testAcceptsPasswordWithMinimumLength(): void
    {
        $password = PlainPassword::fromString('12345678');

        self::assertSame('12345678', $password->toString());
    }

    public function testAcceptsPasswordWithMaximumLength(): void
    {
        $value = str_repeat('a', PlainPassword::MAX_LENGTH);

        self::assertSame($value, PlainPassword::fromString($value)->toString());
    }

    public function testCountsCharactersInsteadOfBytes(): void
    {
        $password = PlainPassword::fromString(str_repeat('é', PlainPassword::MIN_LENGTH));

        self::assertSame(16, strlen($password->toString()));
    }

    public function testValueIsRedactedWhenDumped(): void
    {
        $password = PlainPassword::fromString('correct horse battery staple');

        ob_start();
        var_dump($password);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString('correct horse battery staple', $dump);
        self::assertStringContainsString('[redacted]', $dump);
    }

    #[DataProvider('invalidPasswords')]
    public function testRejectsInvalidPasswords(string $value): void
    {
        $this->expectException(InvalidPasswordException::class);

        PlainPassword::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPasswords(): array
    {
        return [
            'empty' => [''],
            'too short' => ['1234567'],
            'too short in characters but not in bytes' => [str_repeat('é', PlainPassword::MIN_LENGTH - 1)],
            'too long' => [str_repeat('a', PlainPassword::MAX_LENGTH + 1)],
            'invalid utf-8' => ["12345678\xFF"],
        ];
    }
}
