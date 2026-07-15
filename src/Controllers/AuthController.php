<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Login / logout. Email invite + password reset are deferred (Phase 1 scope
 * per the current request is authentication only).
 */
final class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        if (Auth::check()) {
            return $this->redirect('/dashboard');
        }

        return $this->view('auth/login', [
            'title'     => __('auth.login_title'),
            'old_email' => (string) Session::getFlash('old_email', ''),
        ], 200, 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        Csrf::verify($request);

        if (Auth::check()) {
            return $this->redirect('/dashboard');
        }

        $email    = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            Session::flash('error', __('auth.fill_fields'));
            Session::flash('old_email', $email);
            return $this->redirect('/login');
        }

        if (!Auth::attempt($email, $password)) {
            Session::flash('error', __('auth.invalid'));
            Session::flash('old_email', $email);
            return $this->redirect('/login');
        }

        Session::flash('success', __('auth.welcome_back', ['name' => Auth::fullName()]));
        return $this->redirect('/dashboard');
    }

    public function logout(Request $request): Response
    {
        Csrf::verify($request);
        Auth::logout();
        Session::flash('info', __('auth.logged_out'));
        return $this->redirect('/login');
    }
}
