<?php

/**
 * Application configuration.
 *
 * Values are read from the environment (.env, loaded by App\Core\Config::boot()
 * before this file is required). This is the single place that maps raw env
 * keys to typed, namespaced config used across the app.
 */

declare(strict_types=1);

return [
    'app' => [
        'name'  => env('APP_NAME', 'Livret MEM'),
        'env'   => env('APP_ENV', 'production'),
        'debug' => (bool) env('APP_DEBUG', false),
        // Base URL with no trailing slash, e.g. http://localhost/libre/public
        'url'   => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
        'locale' => 'fr',
    ],

    'db' => [
        'host'      => env('DB_HOST', '127.0.0.1'),
        'port'      => (int) env('DB_PORT', 3306),
        'name'      => env('DB_NAME', 'livret_mems'),
        'user'      => env('DB_USER', 'root'),
        'password'  => (string) env('DB_PASSWORD', ''),
        'charset'   => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],

    'session' => [
        'name'     => 'livret_session',
        'lifetime' => (int) env('SESSION_LIFETIME', 120), // minutes
        'path'     => (string) env('SESSION_PATH', '/'),
        'domain'   => (string) env('SESSION_DOMAIN', ''),
        // Secure cookie only when the app URL is https.
        'secure'   => str_starts_with((string) env('APP_URL', ''), 'https://'),
    ],

    'mail' => [
        'host'     => env('MAIL_HOST', ''),
        'port'     => (int) env('MAIL_PORT', 587),
        'user'     => env('MAIL_USER', ''),
        'password' => (string) env('MAIL_PASSWORD', ''),
        'from'     => env('MAIL_FROM', 'no-reply@localhost'),
        'from_name' => env('MAIL_FROM_NAME', 'Livret MEM'),
    ],
];
