<?php

/**
 * Route table. Returns a callable that registers routes on the Router.
 *
 * Format: $router->METHOD('/path/{param}', [Controller::class, 'method'], [$middleware...]);
 * Middleware (auth/role guards) are added from Phase 1 onward.
 */

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Core\Router;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
};
