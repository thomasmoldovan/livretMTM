<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * The HTTP kernel: start session, capture request, load routes, dispatch,
 * translate errors into branded responses, and send.
 */
final class App
{
    public static function run(): void
    {
        Session::start();
        $request = Request::capture();

        try {
            $router = new Router();

            /** @var callable(Router):void $register */
            $register = require base_path('config/routes.php');
            $register($router);

            $response = $router->dispatch($request);
        } catch (HttpException $e) {
            $response = self::renderError($e->getStatusCode(), $e->getMessage());
        } catch (Throwable $e) {
            $response = self::renderThrowable($e);
        }

        $response->send();
    }

    private static function renderError(int $status, string $message): Response
    {
        $title = self::statusTitle($status);

        try {
            $body = View::render('errors/generic', [
                'title'   => $title,
                'status'  => $status,
                'message' => $message !== '' ? $message : $title,
            ]);
        } catch (Throwable) {
            // Fallback if the error view itself can't render.
            $body = '<h1>' . $status . ' — ' . e($title) . '</h1><p>' . e($message) . '</p>';
        }

        return Response::html($body, $status);
    }

    private static function renderThrowable(Throwable $e): Response
    {
        if (Config::isDebug()) {
            $body = '<pre style="margin:0;padding:1.5rem;background:#1F3864;color:#D6E0F0;'
                . 'overflow:auto;font:13px/1.6 ui-monospace,Consolas,monospace;">'
                . e((string) $e)
                . '</pre>';

            return Response::html($body, 500);
        }

        return self::renderError(500, 'Une erreur interne est survenue.');
    }

    private static function statusTitle(int $status): string
    {
        return match ($status) {
            403     => 'Accès refusé',
            404     => 'Page introuvable',
            419     => 'Session expirée',
            default => 'Erreur serveur',
        };
    }
}
