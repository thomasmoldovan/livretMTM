<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base controller with view/redirect conveniences.
 */
abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $template, array $data = [], int $status = 200, ?string $layout = 'layouts/app'): Response
    {
        return Response::html(View::render($template, $data, $layout), $status);
    }

    /** Redirect to an app-relative path (subfolder-aware). */
    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function back(Request $request): Response
    {
        $referer = $request->server['HTTP_REFERER'] ?? url('/');
        return Response::redirect((string) $referer);
    }
}
