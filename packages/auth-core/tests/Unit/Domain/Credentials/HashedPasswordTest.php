<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordHashException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(HashedPassword::class)]
final class HashedPasswordTest extends TestCase
{
    private const string HASH = '$argon2id$v=19$m=65536,t=4,p=1$c2FsdHNhbHQ$aGFzaHZhbHVl';

    public function testKeepsValue(): void
    {
        self::assertSame(self::HASH, HashedPassword::fromString(self::HASH)->toString());
    }

    public function testEquality(): void
    {
        self::assertTrue(HashedPassword::fromString(self::HASH)->equals(HashedPassword::fromString(self::HASH)));
        self::assertFalse(HashedPassword::fromString(self::HASH)->equals(HashedPassword::fromString('$2y$10$otherhashvalue')));
    }

    public function testValueIsRedactedWhenDumped(): void
    {
        $hash = HashedPassword::fromString(self::HASH);

        ob_start();
        var_dump($hash);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString(self::HASH, $dump);
        self::assertStringContainsString('[redacted]', $dump);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidPasswordHashException::class);

        HashedPassword::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'empty' => [''],
            'too long' => [str_repeat('a', HashedPassword::MAX_LENGTH + 1)],
            'newline' => [self::HASH . "\n"],
            'null byte' => [self::HASH . "\0"],
        ];
    }
}
