<?php

/**
 * Route table. Returns a callable that registers routes on the Router.
 *
 * Format: $router->METHOD('/path/{param}', [Controller::class, 'method'], [$middleware...]);
 */

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Core\Router;
use App\Middleware\RequireAuth;

return static function (Router $router): void {
    $auth = [new RequireAuth()];

    // Entry point -> dashboard or login depending on auth state.
    $router->get('/', [HomeController::class, 'index']);

    // Authentication (Phase 1: login/logout only).
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout'], $auth);

    // Authenticated area.
    $router->get('/dashboard', [DashboardController::class, 'index'], $auth);
};
