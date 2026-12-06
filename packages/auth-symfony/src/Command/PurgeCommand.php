<?php

declare(strict_types=1);

namespace PhpAuth\Symfony\Command;

use PhpAuth\Core\Auth;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'php-auth:purge', description: 'Purge expired php-auth data')]
final class PurgeCommand extends Command
{
    public function __construct(private readonly Auth $auth)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('sessions', null, InputOption::VALUE_NONE, 'Purge expired sessions')
            ->addOption('registrations', null, InputOption::VALUE_NONE, 'Purge abandoned pending registrations')
            ->addOption('password-resets', null, InputOption::VALUE_NONE, 'Purge expired password reset requests');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sessions = $input->getOption('sessions') === true;
        $registrations = $input->getOption('registrations') === true;
        $passwordResets = $input->getOption('password-resets') === true;
        $all = !$sessions && !$registrations && !$passwordResets;

        if ($all || $sessions) {
            $output->writeln(sprintf('Sessions: %d', $this->auth->purgeSessions()));
        }

        if ($all || $registrations) {
            $output->writeln(sprintf('Pending registrations: %d', $this->auth->purgePendingRegistrations()));
        }

        if ($all || $passwordResets) {
            $output->writeln(sprintf('Password reset requests: %d', $this->auth->purgeExpiredPasswordResetRequests()));
        }

        return self::SUCCESS;
    }
}
