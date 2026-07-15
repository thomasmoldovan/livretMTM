<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Per-session CSRF token. Verified on every state-changing request.
 * Requires an active session (App boots Session before dispatch).
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY]) || !is_string($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::KEY];
    }

    /** Hidden form field carrying the token (HTML-safe). */
    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function isValid(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION[self::KEY])
            && is_string($_SESSION[self::KEY])
            && hash_equals($_SESSION[self::KEY], $token);
    }

    /**
     * Throw a 419 if the request's token is missing/invalid.
     */
    public static function verify(Request $request): void
    {
        $token = $request->input('_token');
        if (!is_string($token) || !self::isValid($token)) {
            throw HttpException::pageExpired();
        }
    }
}
