<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit;

use PDO;
use PhpAuth\Core\AuthRateLimiters;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\NativePasswordHasher;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoEmailVerificationRequestRepository;
use PhpAuth\Persistence\Pdo\PdoExternalIdentityRepository;
use PhpAuth\Persistence\Pdo\PdoPasswordResetRequestRepository;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoTransactionManager;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdoAuthFactory::class)]
final class PdoAuthFactoryTest extends TestCase
{
    public function testWiresThePdoRepositoriesAndNativeImplementations(): void
    {
        $auth = PdoAuthFactory::create(new PDO('sqlite::memory:'));

        self::assertInstanceOf(PdoUserRepository::class, $auth->users);
        self::assertInstanceOf(PdoCredentialRepository::class, $auth->credentials);
        self::assertInstanceOf(PdoSessionRepository::class, $auth->sessions);
        self::assertInstanceOf(PdoExternalIdentityRepository::class, $auth->externalIdentities);
        self::assertInstanceOf(PdoPasswordResetRequestRepository::class, $auth->passwordResetRequests);
        self::assertInstanceOf(PdoTransactionManager::class, $auth->transactions);
        self::assertInstanceOf(SystemClock::class, $auth->clock);
        self::assertInstanceOf(NativePasswordHasher::class, $auth->passwordHasher);
        self::assertNull($auth->passwordResetSender);
        self::assertNull($auth->emailVerification);
        self::assertNotNull($auth->pendingRegistrationPolicy);
        self::assertSame(
            PendingRegistrationPolicy::DEFAULT_RETENTION_SECONDS,
            $auth->pendingRegistrationPolicy->retentionSeconds(),
        );
        self::assertNull($auth->rateLimiters->login);
        self::assertNull($auth->rateLimiters->register);
        self::assertNull($auth->rateLimiters->passwordReset);
        self::assertNull($auth->rateLimiters->registration);
    }

    public function testWiresEmailVerificationWhenASenderIsGiven(): void
    {
        $sender = new class () implements EmailVerificationSenderInterface {
            public function send(Email $recipient, EmailVerificationToken $token): void
            {
            }
        };
        $policy = EmailVerificationPolicy::create(600);

        $auth = PdoAuthFactory::create(
            new PDO('sqlite::memory:'),
            emailVerificationSender: $sender,
            emailVerificationPolicy: $policy,
        );

        self::assertNotNull($auth->emailVerification);
        self::assertInstanceOf(PdoEmailVerificationRequestRepository::class, $auth->emailVerification->requests);
        self::assertSame($sender, $auth->emailVerification->sender);
        self::assertSame($policy, $auth->emailVerification->policy);
    }

    public function testUsesTheGivenPolicies(): void
    {
        $sessionPolicy = SessionExpirationPolicy::create(3600, 900);
        $passwordResetPolicy = PasswordResetPolicy::create(600);

        $auth = PdoAuthFactory::create(new PDO('sqlite::memory:'), $sessionPolicy, $passwordResetPolicy);

        self::assertSame($sessionPolicy, $auth->sessionPolicy);
        self::assertSame($passwordResetPolicy, $auth->passwordResetPolicy);
    }

    public function testUsesTheGivenPendingRegistrationPolicy(): void
    {
        $policy = PendingRegistrationPolicy::create(3600);

        $auth = PdoAuthFactory::create(new PDO('sqlite::memory:'), pendingRegistrationPolicy: $policy);

        self::assertSame($policy, $auth->pendingRegistrationPolicy);
    }

    public function testUsesTheGivenRateLimiters(): void
    {
        $rateLimiters = new AuthRateLimiters();

        $auth = PdoAuthFactory::create(new PDO('sqlite::memory:'), rateLimiters: $rateLimiters);

        self::assertSame($rateLimiters, $auth->rateLimiters);
    }
}
