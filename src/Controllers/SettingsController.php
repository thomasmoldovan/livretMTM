<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Per-user preferences. Phase 2 scope: the info-tooltip on/off toggle.
 */
final class SettingsController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->view('settings/index', [
            'title' => __('settings.title'),
            'user'  => Auth::user(),
        ]);
    }

    public function update(Request $request): Response
    {
        Csrf::verify($request);

        $showTooltips = $request->input('show_tooltips') !== null;

        Db::execute('UPDATE users SET show_tooltips = ? WHERE id = ?', [
            $showTooltips ? 1 : 0,
            Auth::id(),
        ]);

        Session::flash('success', __('settings.saved'));
        return $this->redirect('/settings');
    }
}
