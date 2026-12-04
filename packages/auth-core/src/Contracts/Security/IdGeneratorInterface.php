<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Security;

interface IdGeneratorInterface
{
    /**
     * Generates a UUID v7 identifier in canonical lowercase form.
     */
    public function generate(): string;
}
