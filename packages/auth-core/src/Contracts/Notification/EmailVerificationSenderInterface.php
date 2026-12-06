<?php

declare(strict_types=1);

namespace PhpAuth\Core\Contracts\Notification;

use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;

interface EmailVerificationSenderInterface
{
    /**
     * Delivers the token to the recipient, usually as a link where the person
     * chooses a password.
     *
     * The implementation decides the transport, the wording and the URL.
     */
    public function send(Email $recipient, EmailVerificationToken $token): void;
}
