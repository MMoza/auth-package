<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Clock;

use DateTimeImmutable;

interface ClockInterface
{
    /**
     * Returns the current instant.
     */
    public function now(): DateTimeImmutable;
}
