<?php
declare(strict_types=1);

namespace App\View;

use RuntimeException;

final readonly class Renderer
{
    public function __construct(private string $basePath) {}

    public function render(string $template, array $data = []): string
    {
        $file = $this->basePath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template {$template} not found");
        }

        if (!function_exists('e')) {
            function e(string $value): string
            {
                return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        ob_start();
        require $this->basePath . '/layout.php';
        return (string) ob_get_clean();
    }
}
