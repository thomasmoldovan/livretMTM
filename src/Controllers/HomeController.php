<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

/**
 * Root entry point. No anonymous access (REQUIREMENTS §2.2), so "/" just routes
 * the visitor to their dashboard or the login page.
 */
final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->redirect(Auth::check() ? '/dashboard' : '/login');
    }
}
