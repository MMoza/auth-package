<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp\Controller;

use PhpAuth\Example\NativePhp\Http\Request;
use PhpAuth\Example\NativePhp\Http\Response;
use PhpAuth\Example\NativePhp\PageFactory;

/**
 * Public landing page: what the project offers and where to read the docs.
 */
final readonly class HomeController
{
    public function __construct(private PageFactory $pages)
    {
    }

    public function show(Request $request, bool $authenticated): Response
    {
        return $this->pages->render($request, 'welcome', [
            'title' => 'php-auth — Autenticación para PHP sin framework',
            'hideHeading' => true,
            'authenticated' => $authenticated,
        ]);
    }
}
