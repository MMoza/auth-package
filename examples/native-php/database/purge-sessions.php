<?php

declare(strict_types=1);

use PhpAuth\Example\NativePhp\Config;
use PhpAuth\Example\NativePhp\Container;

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

$deleted = (new Container(Config::load(__DIR__ . '/../config/config.php')))->auth->purgeSessions();

fwrite(STDOUT, sprintf('Sesiones eliminadas: %d', $deleted) . PHP_EOL);
