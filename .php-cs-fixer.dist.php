<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/packages/auth-core/src',
        __DIR__ . '/packages/auth-core/tests',
        __DIR__ . '/packages/auth-persistence-pdo/src',
        __DIR__ . '/packages/auth-persistence-pdo/tests',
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
