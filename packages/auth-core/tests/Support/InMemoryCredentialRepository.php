<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\DuplicateCredentialException;
use PhpAuth\Core\Domain\Identity\UserId;
use RuntimeException;

final class InMemoryCredentialRepository implements CredentialRepositoryInterface
{
    /** @var array<string, Credential> */
    private array $credentials = [];

    public function __construct(private readonly OperationLog $log)
    {
    }

    public function findByUserId(UserId $userId): ?Credential
    {
        $this->log->record('credentials.findByUserId');

        return $this->credentials[$userId->toString()] ?? null;
    }

    public function add(Credential $credential): void
    {
        $this->log->record('credentials.add');

        $key = $credential->userId()->toString();

        if (isset($this->credentials[$key])) {
            throw new DuplicateCredentialException('The user already has a local credential.');
        }

        $this->credentials[$key] = $credential;
    }

    public function update(Credential $credential): void
    {
        $this->log->record('credentials.update');

        $key = $credential->userId()->toString();

        if (!isset($this->credentials[$key])) {
            throw new RuntimeException('The credential does not exist.');
        }

        $this->credentials[$key] = $credential;
    }

    /**
     * @return list<Credential>
     */
    public function all(): array
    {
        return array_values($this->credentials);
    }
}
