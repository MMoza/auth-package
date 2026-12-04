<?php

declare(strict_types=1);

use PhpAuth\Example\NativePhp\Config;
use PhpAuth\Example\NativePhp\Container;
use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Kernel;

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
    http_response_code(500);
    echo 'Falta ejecutar composer install.';

    return;
}

// Static files under public/ are served by the web server itself.
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;
$file = is_string($path) ? realpath(__DIR__ . $path) : false;

if ($file !== false && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}

$kernel = new Kernel(new Container(Config::load(__DIR__ . '/../config/config.php')));
$request = Request::fromGlobals();
$kernel->send($kernel->handle($request));
