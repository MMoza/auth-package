<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use RuntimeException;

/**
 * Renders the PHP templates of the example.
 */
final readonly class View
{
    public function __construct(private string $directory)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data): string
    {
        $content = $this->renderFile($template . '.php', $data);

        return $this->renderFile('layout.php', $data + ['content' => $content, 'template' => $template]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderFile(string $file, array $data): string
    {
        $path = $this->directory . '/' . $file;

        if (!is_file($path)) {
            throw new RuntimeException(sprintf('The template "%s" does not exist.', $file));
        }

        require_once $this->directory . '/helpers.php';

        $render = static function (string $path, array $data): string {
            extract($data, EXTR_SKIP);

            ob_start();
            require $path;

            return (string) ob_get_clean();
        };

        return $render($path, $data);
    }
}
