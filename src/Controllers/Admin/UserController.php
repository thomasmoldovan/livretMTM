<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Admin user management: create/edit accounts, assign a role, activate/deactivate.
 * Passwords are set directly on the form (no email invite/reset yet — deferred).
 */
final class UserController extends Controller
{
    private const ROLES = ['apprentice', 'tutor', 'trainer', 'admin'];

    public function index(Request $request): Response
    {
        $role = (string) $request->input('role', '');
        $params = [];
        $sql = 'SELECT id, email, first_name, last_name, role, is_active, last_login_at FROM users';

        if (in_array($role, self::ROLES, true)) {
            $sql .= ' WHERE role = ?';
            $params[] = $role;
        }

        $sql .= ' ORDER BY last_name, first_name';

        return $this->view('admin/users/index', [
            'title'        => __('admin.users.title'),
            'users'        => Db::fetchAll($sql, $params),
            'roleFilter'   => $role,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('admin/users/create', [
            'title'  => __('admin.users.create_title'),
            'old'    => Session::getFlash('old', []),
            'errors' => Session::getFlash('errors', []),
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request);

        $data = $this->collectInput($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            return $this->redirect('/admin/users/create');
        }

        Db::execute(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['first_name'],
                $data['last_name'],
                $data['role'],
                $data['is_active'] ? 1 : 0,
            ],
        );

        Session::flash('success', __('admin.users.created'));
        return $this->redirect('/admin/users');
    }

    public function edit(Request $request, string $id): Response
    {
        $user = $this->findUser($id);

        return $this->view('admin/users/edit', [
            'title'  => __('admin.users.edit_title'),
            'user'   => $user,
            'old'    => Session::getFlash('old', []),
            'errors' => Session::getFlash('errors', []),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request);

        $user = $this->findUser($id);
        $data = $this->collectInput($request);
        $errors = $this->validate($data, (int) $user['id']);

        if (!$data['is_active'] && (int) $user['id'] === Auth::id()) {
            $errors[] = __('admin.users.cannot_deactivate_self');
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            return $this->redirect('/admin/users/' . $user['id'] . '/edit');
        }

        if ($data['password'] !== '') {
            Db::execute(
                'UPDATE users SET email = ?, first_name = ?, last_name = ?, role = ?, is_active = ?, password_hash = ? WHERE id = ?',
                [$data['email'], $data['first_name'], $data['last_name'], $data['role'], $data['is_active'] ? 1 : 0, password_hash($data['password'], PASSWORD_DEFAULT), $user['id']],
            );
        } else {
            Db::execute(
                'UPDATE users SET email = ?, first_name = ?, last_name = ?, role = ?, is_active = ? WHERE id = ?',
                [$data['email'], $data['first_name'], $data['last_name'], $data['role'], $data['is_active'] ? 1 : 0, $user['id']],
            );
        }

        Session::flash('success', __('admin.users.updated'));
        return $this->redirect('/admin/users');
    }

    public function toggleActive(Request $request, string $id): Response
    {
        Csrf::verify($request);

        $user = $this->findUser($id);

        if ((int) $user['id'] === Auth::id()) {
            Session::flash('error', __('admin.users.cannot_deactivate_self'));
            return $this->redirect('/admin/users');
        }

        Db::execute('UPDATE users SET is_active = ? WHERE id = ?', [
            (int) $user['is_active'] === 1 ? 0 : 1,
            $user['id'],
        ]);

        Session::flash('success', __('admin.users.updated'));
        return $this->redirect('/admin/users');
    }

    /** @return array<string, mixed> */
    private function findUser(string $id): array
    {
        $user = Db::fetch('SELECT id, email, first_name, last_name, role, is_active FROM users WHERE id = ?', [(int) $id]);
        if ($user === null) {
            throw HttpException::notFound();
        }

        return $user;
    }

    /** @return array<string, mixed> */
    private function collectInput(Request $request): array
    {
        return [
            'email'      => trim((string) $request->input('email', '')),
            'first_name' => trim((string) $request->input('first_name', '')),
            'last_name'  => trim((string) $request->input('last_name', '')),
            'role'       => (string) $request->input('role', ''),
            'password'   => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
            'is_active'  => $request->input('is_active') !== null,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function validate(array $data, ?int $excludeUserId): array
    {
        $errors = [];

        if ($data['email'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = __('admin.users.invalid_email');
        } elseif ($this->emailTaken($data['email'], $excludeUserId)) {
            $errors[] = __('admin.users.email_taken');
        }

        if ($data['first_name'] === '' || $data['last_name'] === '') {
            $errors[] = __('admin.users.missing_name');
        }

        if (!in_array($data['role'], self::ROLES, true)) {
            $errors[] = __('admin.users.invalid_role');
        }

        // Password is required on create (excludeUserId === null); optional on edit.
        if ($excludeUserId === null && $data['password'] === '') {
            $errors[] = __('admin.users.password_required');
        } elseif ($data['password'] !== '') {
            if (mb_strlen($data['password']) < 8) {
                $errors[] = __('admin.users.password_too_short');
            } elseif ($data['password'] !== $data['password_confirmation']) {
                $errors[] = __('admin.users.password_mismatch');
            }
        }

        return $errors;
    }

    private function emailTaken(string $email, ?int $excludeUserId): bool
    {
        if ($excludeUserId === null) {
            return Db::scalar('SELECT id FROM users WHERE email = ?', [$email]) !== null;
        }

        return Db::scalar('SELECT id FROM users WHERE email = ? AND id != ?', [$email, $excludeUserId]) !== null;
    }
}
