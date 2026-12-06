<?php

declare(strict_types=1);

use PhpAuth\Core\Auth;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;
use PhpAuth\Symfony\Command\MigrateCommand;
use PhpAuth\Symfony\Command\PurgeCommand;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(PDO::class)
        ->class(PDO::class)
        ->factory([PdoConnectionFactory::class, 'create'])
        ->public();

    $services->set(Auth::class)
        ->class(Auth::class)
        ->factory([PdoAuthFactory::class, 'create'])
        ->public();

    $services->set(PdoMigrationRunner::class)
        ->args([service(PDO::class)]);

    $services->set(MigrateCommand::class)
        ->args([service(PdoMigrationRunner::class)])
        ->tag('console.command');

    $services->set(PurgeCommand::class)
        ->args([service(Auth::class)])
        ->tag('console.command');
};
