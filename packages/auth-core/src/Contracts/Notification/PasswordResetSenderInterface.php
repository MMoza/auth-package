<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Notification;

use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\Email;

interface PasswordResetSenderInterface
{
    /**
     * Delivers the token to the recipient, usually as a link to the application.
     *
     * The implementation decides the transport, the wording and the URL, so the
     * core stays out of email and HTTP concerns.
     */
    public function send(Email $recipient, PasswordResetToken $token): void;
}
