<?php

declare(strict_types=1);

namespace PhpAuth\Symfony\Command;

use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'php-auth:migrate', description: 'Apply the php-auth database migrations')]
final class MigrateCommand extends Command
{
    public function __construct(private readonly PdoMigrationRunner $runner)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->runner->migrate();
        $output->writeln('php-auth migrations applied.');

        return self::SUCCESS;
    }
}
