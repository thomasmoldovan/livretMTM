<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Session-backed authentication.
 *
 * Phase 1 scope: verify email + password, establish/clear the session, and
 * expose the current user + role. Email invite/set-password and self-service
 * reset are deferred (added when the mail flow lands).
 *
 * @phpstan-type AuthUser array{
 *     id: int|string,
 *     email: string,
 *     first_name: string,
 *     last_name: string,
 *     role: string,
 *     is_active: int|string,
 *     show_tooltips: int|string,
 *     last_login_at: mixed,
 *     created_at: mixed
 * }
 */
final class Auth
{
    private const SESSION_KEY = 'auth_user_id';

    /** @var AuthUser|null Request-scoped cache of the resolved user (null = resolved-as-guest). */
    private static ?array $cached = null;
    private static bool $resolved = false;

    /**
     * Verify credentials and, on success, log the user in.
     */
    public static function attempt(string $email, string $password): bool
    {
        $row = Db::fetch(
            'SELECT id, password_hash, is_active FROM users WHERE email = ?',
            [$email],
        );

        if ($row === null || (int) $row['is_active'] !== 1) {
            return false;
        }

        if (empty($row['password_hash']) || !password_verify($password, (string) $row['password_hash'])) {
            return false;
        }

        self::establish((int) $row['id']);
        return true;
    }

    /** Log a user in by id (regenerates the session to prevent fixation). */
    public static function establish(int $userId): void
    {
        Session::regenerate();
        Session::put(self::SESSION_KEY, $userId);
        self::$cached = null;
        self::$resolved = false;

        Db::execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
    }

    public static function logout(): void
    {
        Session::forget(self::SESSION_KEY);
        self::$cached = null;
        self::$resolved = false;
        Session::regenerate();
    }

    /**
     * The current authenticated user (safe columns only, no password hash),
     * or null if not logged in / inactive.
     *
    * @return AuthUser|null
     */
    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$cached;
        }
        self::$resolved = true;

        $id = Session::get(self::SESSION_KEY);
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            return self::$cached = null;
        }

        $user = Db::fetch(
            'SELECT id, email, first_name, last_name, role, is_active, show_tooltips, last_login_at, created_at
             FROM users WHERE id = ?',
            [(int) $id],
        );

        return self::$cached = ($user !== null && (int) $user['is_active'] === 1) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $role = self::role();
        return $role !== null && in_array($role, $roles, true);
    }

    public static function fullName(): string
    {
        $user = self::user();
        return $user === null ? '' : trim($user['first_name'] . ' ' . $user['last_name']);
    }
}
