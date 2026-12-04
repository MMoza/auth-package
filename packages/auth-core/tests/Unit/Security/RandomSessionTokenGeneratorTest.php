<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Security;

use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RandomSessionTokenGenerator::class)]
final class RandomSessionTokenGeneratorTest extends TestCase
{
    public function testGeneratesTokenOfTheExpectedShape(): void
    {
        $token = (new RandomSessionTokenGenerator())->generate();

        self::assertSame(43, strlen($token->toString()));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}\z/', $token->toString());
    }

    public function testGeneratesDifferentTokens(): void
    {
        $generator = new RandomSessionTokenGenerator();

        $tokens = [];
        for ($i = 0; $i < 1000; $i++) {
            $tokens[] = $generator->generate()->toString();
        }

        self::assertCount(1000, array_unique($tokens));
    }
}
