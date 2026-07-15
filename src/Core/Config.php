<?php

declare(strict_types=1);

namespace App\Core;

use Dotenv\Dotenv;

/**
 * Loads the .env file and exposes typed, dot-notation access to config/config.php.
 *
 * Boot once at the start of every entry point (web + CLI):
 *   Config::boot(base_path());
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    private static bool $booted = false;

    public static function boot(string $basePath): void
    {
        if (self::$booted) {
            return;
        }

        // Load .env (immutable: never overwrite real environment variables).
        // safeLoad() does not throw when the file is absent (e.g. on a host
        // that injects env vars directly).
        if (is_file($basePath . DIRECTORY_SEPARATOR . '.env')) {
            Dotenv::createImmutable($basePath)->safeLoad();
        }

        // config/config.php reads env() so it must be required AFTER dotenv loads.
        self::$items = require $basePath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
        self::$booted = true;
    }

    /**
     * Get a config value by dot-notation key (e.g. "db.host").
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;

        foreach (explode('.', $key) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }

        return $value;
    }

    public static function isDebug(): bool
    {
        return (bool) self::get('app.debug', false);
    }

    public static function isProduction(): bool
    {
        return self::get('app.env') === 'production';
    }

    /**
     * Absolute URL for an app-relative path, e.g. url('assets/css/app.css').
     */
    public static function url(string $path = ''): string
    {
        $base = (string) self::get('app.url', '');
        return $path === '' ? $base : $base . '/' . ltrim($path, '/');
    }
}
