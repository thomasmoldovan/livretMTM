<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/**
 * Gate that requires the authenticated user to hold one of the given roles.
 * Assumes RequireAuth already ran (guests fail the role check and get a 403
 * rather than a redirect, since this middleware doesn't handle "not logged in").
 */
final class RequireRole
{
    /** @param string[] $roles */
    public function __construct(private readonly array $roles)
    {
    }

    public function __invoke(Request $request, callable $next): Response
    {
        if (!Auth::hasRole(...$this->roles)) {
            throw HttpException::forbidden();
        }

        return $next($request);
    }
}
