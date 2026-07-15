<?php

/**
 * Route table. Returns a callable that registers routes on the Router.
 *
 * Format: $router->METHOD('/path/{param}', [Controller::class, 'method'], [$middleware...]);
 */

declare(strict_types=1);

use App\Controllers\Admin\LivretController;
use App\Controllers\Admin\PromotionController;
use App\Controllers\Admin\UserController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\LivretController as MyLivretController;
use App\Controllers\SettingsController;
use App\Core\Router;
use App\Middleware\RequireAuth;
use App\Middleware\RequireRole;

return static function (Router $router): void {
    $auth  = [new RequireAuth()];
    $admin = [new RequireAuth(), new RequireRole(['admin'])];

    // Entry point -> dashboard or login depending on auth state.
    $router->get('/', [HomeController::class, 'index']);

    // Authentication (Phase 1: login/logout only).
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout'], $auth);

    // Authenticated area.
    $router->get('/dashboard', [DashboardController::class, 'index'], $auth);

    // Per-user settings (any role).
    $router->get('/settings', [SettingsController::class, 'show'], $auth);
    $router->post('/settings', [SettingsController::class, 'update'], $auth);

    // Livret overview + section navigation (privacy-isolated: apprentice/tutor/
    // trainer see only their own/assigned livret; admin sees any).
    $router->get('/livrets/{id}', [MyLivretController::class, 'show'], $auth);
    $router->get('/livrets/{id}/{key}', [MyLivretController::class, 'section'], $auth);
    $router->post('/livrets/{id}/{key}', [MyLivretController::class, 'saveSection'], $auth);

    // Admin — users.
    $router->get('/admin/users', [UserController::class, 'index'], $admin);
    $router->get('/admin/users/create', [UserController::class, 'create'], $admin);
    $router->post('/admin/users', [UserController::class, 'store'], $admin);
    $router->get('/admin/users/{id}/edit', [UserController::class, 'edit'], $admin);
    $router->post('/admin/users/{id}/edit', [UserController::class, 'update'], $admin);
    $router->post('/admin/users/{id}/toggle-active', [UserController::class, 'toggleActive'], $admin);

    // Admin — promotions.
    $router->get('/admin/promotions', [PromotionController::class, 'index'], $admin);
    $router->get('/admin/promotions/create', [PromotionController::class, 'create'], $admin);
    $router->post('/admin/promotions', [PromotionController::class, 'store'], $admin);
    $router->get('/admin/promotions/{id}/edit', [PromotionController::class, 'edit'], $admin);
    $router->post('/admin/promotions/{id}/edit', [PromotionController::class, 'update'], $admin);
    $router->post('/admin/promotions/{id}/status', [PromotionController::class, 'toggleStatus'], $admin);

    // Admin — livrets.
    $router->get('/admin/livrets', [LivretController::class, 'index'], $admin);
    $router->get('/admin/livrets/create', [LivretController::class, 'create'], $admin);
    $router->post('/admin/livrets', [LivretController::class, 'store'], $admin);
    $router->get('/admin/livrets/{id}', [LivretController::class, 'show'], $admin);
    $router->post('/admin/livrets/{id}/status', [LivretController::class, 'updateStatus'], $admin);
};
