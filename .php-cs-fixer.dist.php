<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/tests/Contract',
        __DIR__ . '/tests/release',
        __DIR__ . '/tools',
        __DIR__ . '/packages/auth-core/src',
        __DIR__ . '/packages/auth-core/tests',
        __DIR__ . '/packages/auth-laravel/src',
        __DIR__ . '/packages/auth-laravel/tests',
        __DIR__ . '/packages/auth-symfony/src',
        __DIR__ . '/packages/auth-symfony/tests',
        __DIR__ . '/packages/auth-oidc-client/src',
        __DIR__ . '/packages/auth-oidc-client/tests',
        __DIR__ . '/packages/auth-persistence-pdo/src',
        __DIR__ . '/packages/auth-persistence-pdo/tests',
        __DIR__ . '/examples/native-php/src',
        __DIR__ . '/examples/native-php/tests',
        __DIR__ . '/examples/native-php/config',
        __DIR__ . '/examples/native-php/database',
        __DIR__ . '/examples/native-php/public',
        __DIR__ . '/examples/native-php/templates',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'blank_line_before_statement' => ['statements' => ['return']],
        'declare_strict_types' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'strict_comparison' => true,
        'trailing_comma_in_multiline' => true,
    ])
    ->setFinder($finder);
