<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Transaction;

interface TransactionManagerInterface
{
    /**
     * Runs the operation inside a transaction: it is committed when the
     * operation returns and rolled back when it throws.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function transactional(callable $operation): mixed;
}
