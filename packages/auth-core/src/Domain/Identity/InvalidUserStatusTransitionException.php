<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use LogicException;

/**
 * The requested status change is not valid for the current status.
 */
final class InvalidUserStatusTransitionException extends LogicException
{
}
