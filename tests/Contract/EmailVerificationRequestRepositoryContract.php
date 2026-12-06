<?php

declare(strict_types=1);

namespace PhpAuth\Tests\Contract;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Contracts\Persistence\EmailVerificationRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;

/**
 * Behaviour that every implementation of
 * EmailVerificationRequestRepositoryInterface must satisfy.
 */
trait EmailVerificationRequestRepositoryContract
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';

    /**
     * Returns the repository after emptying its storage.
     */
    abstract protected function emailVerificationRequestsOnEmptyStorage(): EmailVerificationRequestRepositoryInterface;

    /**
     * Stores a user, which the request repository needs to exist.
     */
    abstract protected function persistUser(User $user): void;

    public function testFindsAStoredRequestByTokenHash(): void
    {
        $repository = $this->emailVerificationRequestsOnEmptyStorage();
        $this->persistUsers();
        $request = self::request(self::USER_ID, self::token());
        $repository->add($request);

        $found = $repository->findByTokenHash($request->tokenHash());

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals($request->userId()));
        self::assertTrue($found->tokenHash()->equals($request->tokenHash()));
        self::assertEquals($request->requestedAt(), $found->requestedAt());
        self::assertEquals($request->expiresAt(), $found->expiresAt());
    }

    public function testReplacesThePreviousRequestOfTheUser(): void
    {
        $repository = $this->emailVerificationRequestsOnEmptyStorage();
        $this->persistUsers();
        $first = self::request(self::USER_ID, self::token());
        $second = self::request(self::USER_ID, self::token());
        $repository->add($first);

        $repository->add($second);

        self::assertNull($repository->findByTokenHash($first->tokenHash()));
        self::assertNotNull($repository->findByTokenHash($second->tokenHash()));
    }

    public function testKeepsRequestsOfDifferentUsers(): void
    {
        $repository = $this->emailVerificationRequestsOnEmptyStorage();
        $this->persistUsers();
        $first = self::request(self::USER_ID, self::token());
        $second = self::request(self::OTHER_USER_ID, self::token());
        $repository->add($first);
        $repository->add($second);

        self::assertNotNull($repository->findByTokenHash($first->tokenHash()));
        self::assertNotNull($repository->findByTokenHash($second->tokenHash()));
    }

    public function testReturnsNullForAnUnknownTokenHash(): void
    {
        $repository = $this->emailVerificationRequestsOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::request(self::USER_ID, self::token()));

        self::assertNull($repository->findByTokenHash(
            HashedEmailVerificationToken::fromToken(self::token()),
        ));
    }

    public function testRemoveDeletesTheRequest(): void
    {
        $repository = $this->emailVerificationRequestsOnEmptyStorage();
        $this->persistUsers();
        $request = self::request(self::USER_ID, self::token());
        $repository->add($request);

        $repository->remove($request);

        self::assertNull($repository->findByTokenHash($request->tokenHash()));
    }

    private function persistUsers(): void
    {
        $this->persistUser(self::user(self::USER_ID, 'user@example.com'));
        $this->persistUser(self::user(self::OTHER_USER_ID, 'other@example.com'));
    }

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
    }

    private static function token(): EmailVerificationToken
    {
        return EmailVerificationToken::generate();
    }

    private static function user(string $id, string $email): User
    {
        return User::register(UserId::fromString($id), Email::fromString($email), self::now());
    }

    private static function request(string $userId, EmailVerificationToken $token): EmailVerificationRequest
    {
        return EmailVerificationRequest::create(
            UserId::fromString($userId),
            HashedEmailVerificationToken::fromToken($token),
            self::now(),
            EmailVerificationPolicy::default(),
        );
    }
}
