<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = 'public'): string
    {
        $viewsDir = (string) config('app.paths.views');
        $viewFile = $viewsDir . '/' . ltrim($template, '/') . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException("Vue introuvable : {$template}");
        }

        $content = self::renderFile($viewFile, $data);

        if ($layout === null) {
            return $content;
        }

        $layoutFile = $viewsDir . '/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout introuvable : {$layout}");
        }

        return self::renderFile($layoutFile, array_merge($data, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function renderFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
