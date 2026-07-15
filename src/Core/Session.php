<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Hardened wrapper around native PHP sessions, plus simple one-shot flash data.
 */
final class Session
{
    private const FLASH_NEW = '_flash_new';
    private const FLASH_OLD = '_flash_old';

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $cfg = Config::get('session');

        session_name((string) ($cfg['name'] ?? 'livret_session'));
        session_set_cookie_params([
            'lifetime' => ((int) ($cfg['lifetime'] ?? 120)) * 60,
            'path'     => (string) ($cfg['path'] ?? '/'),
            'domain'   => (string) ($cfg['domain'] ?? ''),
            'secure'   => (bool) ($cfg['secure'] ?? false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        // Age flash data: this request can read what the previous one set,
        // then it is discarded on the next request.
        $_SESSION[self::FLASH_OLD] = $_SESSION[self::FLASH_NEW] ?? [];
        $_SESSION[self::FLASH_NEW] = [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Set a value readable only on the next request. */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION[self::FLASH_NEW][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        return $_SESSION[self::FLASH_OLD][$key] ?? $default;
    }

    public static function hasFlash(string $key): bool
    {
        return isset($_SESSION[self::FLASH_OLD][$key]);
    }

    /** Prevent session fixation after a privilege change (e.g. login). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => 'Lax',
                ]
            );
        }
        session_destroy();
    }
}
