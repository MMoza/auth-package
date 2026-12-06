<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use RuntimeException;

/**
 * Records the tokens it is asked to deliver, so that tests can inspect them.
 */
final class RecordingEmailVerificationSender implements EmailVerificationSenderInterface
{
    /** @var list<array{email: string, token: string}> */
    private array $deliveries = [];

    public function send(Email $recipient, EmailVerificationToken $token): void
    {
        $this->deliveries[] = ['email' => $recipient->toString(), 'token' => $token->toString()];
    }

    /**
     * @return list<array{email: string, token: string}>
     */
    public function deliveries(): array
    {
        return $this->deliveries;
    }

    public function lastToken(): string
    {
        $last = end($this->deliveries);

        if ($last === false) {
            throw new RuntimeException('No token has been delivered.');
        }

        return $last['token'];
    }
}
