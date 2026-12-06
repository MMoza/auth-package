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

$auth = (new Container(Config::load(__DIR__ . '/../config/config.php')))->auth;

fwrite(STDOUT, sprintf('Sesiones eliminadas: %d', $auth->purgeSessions()) . PHP_EOL);
fwrite(STDOUT, sprintf('Registros pendientes eliminados: %d', $auth->purgePendingRegistrations()) . PHP_EOL);
fwrite(STDOUT, sprintf('Solicitudes de contraseña eliminadas: %d', $auth->purgeExpiredPasswordResetRequests()) . PHP_EOL);
