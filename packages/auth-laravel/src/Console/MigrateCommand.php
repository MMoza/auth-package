<?php

declare(strict_types=1);

namespace PhpAuth\Laravel\Console;

use Illuminate\Console\Command;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;

final class MigrateCommand extends Command
{
    protected $signature = 'php-auth:migrate';

    protected $description = 'Apply the php-auth database migrations';

    public function __construct(private readonly PdoMigrationRunner $runner)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->runner->migrate();
        $this->info('php-auth migrations applied.');

        return self::SUCCESS;
    }
}
