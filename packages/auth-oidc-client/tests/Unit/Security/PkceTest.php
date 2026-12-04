<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Security;

use PhpAuth\Oidc\Security\Pkce;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Pkce::class)]
final class PkceTest extends TestCase
{
    public function testGeneratesWellFormedVerifier(): void
    {
        $verifier = Pkce::generateVerifier();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}\z/', $verifier);
        self::assertNotSame($verifier, Pkce::generateVerifier());
    }

    public function testChallengeMatchesTheReferenceVector(): void
    {
        // RFC 7636, appendix B.
        self::assertSame(
            'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
            Pkce::challenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'),
        );
    }
}
