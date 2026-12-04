<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

/**
 * Records the operations performed by test doubles, so that tests can assert
 * the order in which collaborators were called.
 */
final class OperationLog
{
    /** @var list<string> */
    private array $entries = [];

    public function record(string $entry): void
    {
        $this->entries[] = $entry;
    }

    /**
     * @return list<string>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    public function clear(): void
    {
        $this->entries = [];
    }
}
