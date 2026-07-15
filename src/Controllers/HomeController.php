<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;

/**
 * Skeleton landing page — proves the full pipeline end-to-end in Phase 0.
 * Replaced by the real dashboard/auth entry points in later phases.
 */
final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('home', [
            'title'       => __('home.title'),
            'appName'     => (string) Config::get('app.name'),
            'appEnv'      => (string) Config::get('app.env'),
            'phpVersion'  => PHP_VERSION,
            'dbConnected' => Db::ping(),
        ]);
    }
}
