<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

/**
 * Authenticated landing page. A minimal placeholder for now — the real
 * per-role dashboards (livrets + pending actions) arrive in Phase 3.
 */
final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('dashboard/index', [
            'title' => __('dashboard.title'),
            'user'  => Auth::user(),
        ]);
    }
}
