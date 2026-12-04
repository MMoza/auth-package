<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use PDOException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Session\SessionToken;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoSessionRepository::class)]
final class PdoSessionRepositoryTest extends DatabaseTestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string OTHER_SESSION_ID = '0193a5f0-0000-7000-8000-000000000011';
    private const string TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';
    private const string OTHER_TOKEN = 'ZyXwVuTsRqPoNmLkJiHgFeDcBa9876543210-_ZyXwV';

    private PdoSessionRepository $repository;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PdoSessionRepository(self::$pdo);
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
        $this->seedUser(self::USER_ID, 'user@example.com');
        $this->seedUser(self::OTHER_USER_ID, 'other@example.com');
    }

    public function testStoresAndFindsSessionById(): void
    {
        $session = $this->session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $this->repository->add($session);

        $found = $this->repository->findById($session->id());

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals($session->userId()));
        self::assertTrue($found->tokenHash()->equals($session->tokenHash()));
        self::assertEquals($session->createdAt(), $found->createdAt());
        self::assertEquals($session->lastActivityAt(), $found->lastActivityAt());
        self::assertEquals($session->expiresAt(), $found->expiresAt());
        self::assertNull($found->revokedAt());
    }

    public function testFindsSessionByTokenHash(): void
    {
        $session = $this->session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $this->repository->add($session);

        $found = $this->repository->findByTokenHash(HashedSessionToken::fromToken(SessionToken::fromString(self::TOKEN)));

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($session->id()));
    }

    public function testReturnsNullForUnknownTokenHash(): void
    {
        $this->repository->add($this->session(self::SESSION_ID, self::USER_ID, self::TOKEN));

        $unknown = HashedSessionToken::fromToken(SessionToken::fromString(self::OTHER_TOKEN));

        self::assertNull($this->repository->findByTokenHash($unknown));
    }

    public function testUpdatesActivityAndRevocation(): void
    {
        $session = $this->session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $this->repository->add($session);

        $policy = SessionExpirationPolicy::create(3600, 1800);
        $session->recordActivity($this->now->modify('+100 seconds'), $policy);
        $session->revoke($this->now->modify('+200 seconds'));
        $this->repository->update($session);

        $found = $this->repository->findById($session->id());

        self::assertNotNull($found);
        self::assertEquals($this->now->modify('+100 seconds'), $found->lastActivityAt());
        self::assertEquals($this->now->modify('+200 seconds'), $found->revokedAt());
    }

    public function testRevokesEverySessionOfTheUser(): void
    {
        $first = $this->session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $second = $this->session(self::OTHER_SESSION_ID, self::USER_ID, self::OTHER_TOKEN);
        $other = $this->session('0193a5f0-0000-7000-8000-000000000012', self::OTHER_USER_ID, 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdF');
        $this->repository->add($first);
        $this->repository->add($second);
        $this->repository->add($other);

        $revokedAt = $this->now->modify('+10 seconds');
        $revoked = $this->repository->revokeAllForUser(UserId::fromString(self::USER_ID), $revokedAt);

        self::assertSame(2, $revoked);
        self::assertEquals($revokedAt, $this->repository->findById($first->id())?->revokedAt());
        self::assertEquals($revokedAt, $this->repository->findById($second->id())?->revokedAt());
        self::assertNull($this->repository->findById($other->id())?->revokedAt());
    }

    public function testRevokeAllDoesNotCountAlreadyRevokedSessions(): void
    {
        $session = $this->session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $session->revoke($this->now);
        $this->repository->add($session);

        self::assertSame(0, $this->repository->revokeAllForUser(UserId::fromString(self::USER_ID), $this->now));
    }

    public function testRejectsDuplicatedTokenHash(): void
    {
        $this->repository->add($this->session(self::SESSION_ID, self::USER_ID, self::TOKEN));

        $this->expectException(PDOException::class);

        $this->repository->add($this->session(self::OTHER_SESSION_ID, self::OTHER_USER_ID, self::TOKEN));
    }

    private function seedUser(string $id, string $email): void
    {
        (new PdoUserRepository(self::$pdo))->add(User::register(
            UserId::fromString($id),
            Email::fromString($email),
            $this->now,
        ));
    }

    private function session(string $id, string $userId, string $token): Session
    {
        return Session::start(
            SessionId::fromString($id),
            UserId::fromString($userId),
            HashedSessionToken::fromToken(SessionToken::fromString($token)),
            $this->now,
            SessionExpirationPolicy::create(3600, 1800),
        );
    }
}
