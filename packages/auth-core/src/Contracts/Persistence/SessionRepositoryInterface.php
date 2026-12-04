<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Persistence;

use PhpAuth\Core\Domain\Session\Session;

interface SessionRepositoryInterface
{
    public function add(Session $session): void;
}
