<?php

declare(strict_types=1);

namespace PhpAuth\Laravel\Console;

use Illuminate\Console\Command;
use PhpAuth\Core\Auth;

final class PurgeCommand extends Command
{
    protected $signature = 'php-auth:purge
                            {--sessions : Purge expired sessions}
                            {--registrations : Purge abandoned pending registrations}
                            {--password-resets : Purge expired password reset requests}';

    protected $description = 'Purge expired php-auth data';

    public function __construct(private readonly Auth $auth)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $sessions = $this->option('sessions') === true;
        $registrations = $this->option('registrations') === true;
        $passwordResets = $this->option('password-resets') === true;
        $all = !$sessions && !$registrations && !$passwordResets;

        if ($all || $sessions) {
            $this->line(sprintf('Sessions: %d', $this->auth->purgeSessions()));
        }

        if ($all || $registrations) {
            $this->line(sprintf('Pending registrations: %d', $this->auth->purgePendingRegistrations()));
        }

        if ($all || $passwordResets) {
            $this->line(sprintf('Password reset requests: %d', $this->auth->purgeExpiredPasswordResetRequests()));
        }

        return self::SUCCESS;
    }
}
