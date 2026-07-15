<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Minimal PHP-template renderer.
 *
 *   View::render('home', $data)                 // wraps in layouts/app
 *   View::render('pdf/livret', $data, 'layouts/pdf')
 *   View::render('home', $data, null)           // no layout
 *
 * Template names use "/" or "." as folder separators, relative to views/.
 */
final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::renderPartial($template, $data);

        if ($layout !== null) {
            $content = self::renderPartial($layout, array_merge($data, ['content' => $content]));
        }

        return $content;
    }

    /**
     * Render a single template file to a string (no layout wrapping).
     *
     * @param array<string, mixed> $data
     */
    public static function renderPartial(string $template, array $data = []): string
    {
        $relative = str_replace('.', '/', $template);
        $file = base_path('views/' . $relative . '.php');

        if (!is_file($file)) {
            throw new RuntimeException("View not found: {$template} ({$file})");
        }

        return (static function () use ($file, $data): string {
            extract($data, EXTR_SKIP);
            ob_start();
            include $file;
            return (string) ob_get_clean();
        })();
    }
}
