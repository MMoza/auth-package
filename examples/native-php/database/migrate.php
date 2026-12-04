<?php

declare(strict_types=1);

use PhpAuth\Example\NativePhp\Config;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;

$autoloaders = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
];

$loaded = false;
foreach ($autoloaders as $autoloader) {
    if (is_file($autoloader)) {
        require $autoloader;
        $loaded = true;

        break;
    }
}

if (!$loaded) {
    fwrite(STDERR, 'Falta ejecutar composer install.' . PHP_EOL);

    exit(1);
}

$config = Config::load(__DIR__ . '/../config/config.php');
$pdo = PdoConnectionFactory::create($config->dsn, $config->dbUsername, $config->dbPassword);

(new PdoMigrationRunner($pdo))->migrate();

fwrite(STDOUT, 'Migraciones aplicadas.' . PHP_EOL);
