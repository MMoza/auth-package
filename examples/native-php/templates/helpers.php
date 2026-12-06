<?php

declare(strict_types=1);

/**
 * Escapes a value for HTML output. Every value printed in a template goes
 * through this function.
 */
function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
