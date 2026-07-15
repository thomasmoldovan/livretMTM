<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Gate that redirects guests to the login page. Invokable so it slots into the
 * Router's middleware pipeline: fn(Request, callable $next): Response.
 */
final class RequireAuth
{
    public function __invoke(Request $request, callable $next): Response
    {
        if (Auth::guest()) {
            Session::flash('info', __('auth.please_login'));
            return Response::redirect(url('/login'));
        }

        return $next($request);
    }
}
