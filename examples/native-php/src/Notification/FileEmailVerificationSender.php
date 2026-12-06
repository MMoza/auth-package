<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Notification;

use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use RuntimeException;

/**
 * Development sender: it writes the message to a file instead of delivering it,
 * so the flow can be tried without a mail server.
 *
 * A real application implements EmailVerificationSenderInterface with its mail
 * library, and builds the same kind of link.
 */
final readonly class FileEmailVerificationSender implements EmailVerificationSenderInterface
{
    public function __construct(
        private string $directory,
        private string $baseUrl,
    ) {
    }

    public function send(Email $recipient, EmailVerificationToken $token): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o700, true) && !is_dir($this->directory)) {
            throw new RuntimeException(sprintf('The mail directory "%s" could not be created.', $this->directory));
        }

        $url = rtrim($this->baseUrl, '/') . '/register/complete?token=' . rawurlencode($token->toString());
        $message = sprintf(
            "Para: %s\nAsunto: Crea tu cuenta\n\n"
            . "Abre este enlace para elegir tu contraseña y activar la cuenta:\n%s\n\n"
            . "El enlace caduca en 24 horas y solo puede usarse una vez.\n",
            $recipient->toString(),
            $url,
        );

        $file = sprintf(
            '%s/email-verification-%s-%s.txt',
            $this->directory,
            date('Ymd-His'),
            bin2hex(random_bytes(4)),
        );

        if (file_put_contents($file, $message) === false) {
            throw new RuntimeException(sprintf('The message could not be written to "%s".', $file));
        }
    }
}
