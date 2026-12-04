<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\SetLocalPassword\SetLocalPassword;
use PhpAuth\Oidc\Application\SetLocalPassword\SetLocalPasswordRequest;
use PhpAuth\Oidc\Exception\InvalidPasswordSetupProofException;
use PhpAuth\Oidc\Exception\PasswordAlreadySetException;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SetLocalPassword::class)]
final class SetLocalPasswordTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000003';
    private const string NEW_PASSWORD = 'another correct horse battery';

    private FrozenClock $clock;

    private SignedPasswordSetupProof $proofs;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private SetLocalPassword $setLocalPassword;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(TestProvider::now());
        $this->proofs = new SignedPasswordSetupProof(str_repeat('s', 32));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->credentials = new InMemoryCredentialRepository(new OperationLog());
        $this->setLocalPassword = new SetLocalPassword(
            $this->proofs,
            $this->users,
            $this->credentials,
            new FakePasswordHasher(new OperationLog()),
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
        );
    }

    public function testCreatesTheLocalCredential(): void
    {
        $this->seedUser();

        $this->setLocalPassword->execute($this->request());

        $credential = $this->credentials->findByUserId(UserId::fromString(self::USER_ID));

        self::assertNotNull($credential);
        self::assertSame('fake$' . self::NEW_PASSWORD, $credential->passwordHash()->toString());
        self::assertEquals($this->clock->now(), $credential->createdAt());
    }

    public function testRejectsAProofOfAnotherAccount(): void
    {
        $this->seedUser();
        $proof = $this->proofs->issue(UserId::fromString(self::OTHER_USER_ID), $this->clock->now());

        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->setLocalPassword->execute(new SetLocalPasswordRequest(self::USER_ID, $proof, self::NEW_PASSWORD));
    }

    public function testRejectsAForgedProof(): void
    {
        $this->seedUser();

        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->setLocalPassword->execute(new SetLocalPasswordRequest(self::USER_ID, 'forged.proof', self::NEW_PASSWORD));
    }

    public function testRejectsAnExpiredProof(): void
    {
        $this->seedUser();
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), $this->clock->now());
        $this->clock->set($this->clock->now()->modify('+301 seconds'));

        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->setLocalPassword->execute(new SetLocalPasswordRequest(self::USER_ID, $proof, self::NEW_PASSWORD));
    }

    public function testRejectsAWeakPassword(): void
    {
        $this->seedUser();
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), $this->clock->now());

        $this->expectException(InvalidPasswordException::class);

        $this->setLocalPassword->execute(new SetLocalPasswordRequest(self::USER_ID, $proof, 'short'));
    }

    public function testRejectsAnAccountThatAlreadyHasAPassword(): void
    {
        $this->seedUser();
        $this->credentials->add(Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString('fake$correct horse battery staple'),
            $this->clock->now(),
        ));

        $this->expectException(PasswordAlreadySetException::class);

        $this->setLocalPassword->execute($this->request());
    }

    public function testRejectsUnknownUser(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->setLocalPassword->execute($this->request());
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->seedUser();
        $user->disable($this->clock->now());

        $this->expectException(UserCannotAuthenticateException::class);

        $this->setLocalPassword->execute($this->request());
    }

    private function request(): SetLocalPasswordRequest
    {
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), $this->clock->now());

        return new SetLocalPasswordRequest(self::USER_ID, $proof, self::NEW_PASSWORD);
    }

    private function seedUser(): User
    {
        $user = User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        );
        $this->users->add($user);

        return $user;
    }
}
