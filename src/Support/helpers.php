<?php

/**
 * Global helper functions (autoloaded via Composer "files").
 *
 * Kept intentionally small: the pure/bootstrap helpers (base_path, env, e, __,
 * dd) must not assume any Core class exists. The convenience helpers below
 * reference App\Core\* classes, which is safe because they are only resolved
 * when the function is *called* (after the autoloader is registered).
 */

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\View;

if (!function_exists('base_path')) {
    /**
     * Absolute path to the project root, optionally with a sub-path appended.
     */
    function base_path(string $path = ''): string
    {
        $root = dirname(__DIR__, 2); // src/Support -> project root
        return $path === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }
}

if (!function_exists('env')) {
    /**
     * Read an environment value (populated by phpdotenv into $_ENV / $_SERVER).
     * Casts the common string literals to their real types.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            'empty', '(empty)' => '',
            default            => $value,
        };
    }
}

if (!function_exists('e')) {
    /**
     * Escape a value for safe HTML output. Use on EVERY dynamic string in views.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('__')) {
    /**
     * Translate a key from lang/fr.php. Supports dot notation (e.g. "nav.dashboard")
     * and :placeholder substitution. Falls back to the key itself if missing.
        *
        * @param array<string, mixed> $replace
     */
    function __(string $key, array $replace = []): string
    {
        static $strings = null;

        if ($strings === null) {
            $file = base_path('lang/fr.php');
            $strings = is_file($file) ? (require $file) : [];
        }

        $value = $strings;
        foreach (explode('.', $key) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                $value = $key; // missing -> return the key for visibility
                break;
            }
        }

        if (!is_string($value)) {
            return $key;
        }

        foreach ($replace as $search => $replacement) {
            $value = str_replace(':' . $search, (string) $replacement, $value);
        }

        return $value;
    }
}

if (!function_exists('lang')) {
    /**
     * Raw (non-string-coerced) access to a lang/fr.php value by dot key —
     * for arrays (option lists, structured help content). Use __() instead
     * for plain strings, which also does :placeholder substitution.
     */
    function lang(string $key, mixed $default = null): mixed
    {
        static $strings = null;

        if ($strings === null) {
            $file = base_path('lang/fr.php');
            $strings = is_file($file) ? (require $file) : [];
        }

        $value = $strings;
        foreach (explode('.', $key) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }

        return $value;
    }
}

if (!function_exists('url')) {
    /**
     * Absolute URL for an app-relative path (respects the subfolder base).
     */
    function url(string $path = ''): string
    {
        return Config::url($path);
    }
}

if (!function_exists('asset')) {
    /**
     * URL for a file under public/assets, e.g. asset('css/app.css').
     *
     * Appends a `?v=<mtime>` cache-buster so browsers pick up edited CSS/JS
     * immediately instead of serving a stale cached copy after a deploy.
     */
    function asset(string $path): string
    {
        $relative = ltrim($path, '/');
        $url      = Config::url('assets/' . $relative);

        $file = base_path('public/assets/' . $relative);
        $mtime = is_file($file) ? filemtime($file) : false;

        return $mtime !== false ? $url . '?v=' . $mtime : $url;
    }
}

if (!function_exists('config')) {
    /**
     * Read a config value by dot-notation key (e.g. config('app.name')).
     */
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('current_user')) {
    /**
     * The current authenticated user array, or null. Safe columns only.
     *
     * @return array<string, mixed>|null
     */
    function current_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return Auth::check();
    }
}

if (!function_exists('user_has_role')) {
    function user_has_role(string ...$roles): bool
    {
        return Auth::hasRole(...$roles);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    /** Hidden CSRF input (already HTML-safe). Echo raw inside <form>. */
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('method_field')) {
    /** Hidden field to spoof PUT/PATCH/DELETE from an HTML form. */
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('info_icon')) {
    /**
     * A small "i" info icon with a hover/focus tooltip, rendered next to a
     * field or heading. Hidden when the current user has turned tooltips off
     * in their settings (guests/unresolved users default to shown).
     */
    function info_icon(string $text): string
    {
        $user = current_user();
        if ($user !== null && (int) ($user['show_tooltips'] ?? 1) === 0) {
            return '';
        }

        return partial('partials/info-icon', ['text' => $text]);
    }
}

if (!function_exists('form_input_class')) {
    /** Shared Tailwind class string for text/date/number inputs, selects, and textareas. */
    function form_input_class(): string
    {
        return 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-icf-accent focus:outline-none focus:ring-1 focus:ring-icf-accent';
    }
}

if (!function_exists('form_button_class')) {
    /** Shared Tailwind class string for the primary submit button. */
    function form_button_class(): string
    {
        return 'rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
    }
}

if (!function_exists('partial')) {
    /**
     * Render a view partial to a string (no layout). Use inside views:
     *   <?= partial('partials/flash') ?>
     *
     * @param array<string, mixed> $data
     */
    function partial(string $template, array $data = []): string
    {
        return View::renderPartial($template, $data);
    }
}

if (!function_exists('dd')) {
    /**
     * Dump and die (development aid only).
     *
     * Terminates the process, so it cannot run inside the test process; its
     * behaviour is covered by a subprocess test instead (see HelpersTest).
     *
     * @codeCoverageIgnore
     */
    function dd(mixed ...$vars): never
    {
        http_response_code(500);
        echo '<pre style="padding:1rem;background:#1F3864;color:#D6E0F0;overflow:auto;">';
        foreach ($vars as $var) {
            var_dump($var);
        }
        echo '</pre>';
        exit(1);
    }
}
