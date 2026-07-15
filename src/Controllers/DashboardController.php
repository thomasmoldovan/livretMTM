<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\LivretRepository;

/**
 * Authenticated landing page. Shows the livret(s) relevant to the current
 * role — the apprentice's own livret, the tutor's/trainer's assigned livrets,
 * or a quick overview for admin (who manages livrets under /admin/livrets).
 */
final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $role = $user['role'] ?? null;
        $id   = (int) ($user['id'] ?? 0);

        $livrets = match ($role) {
            'apprentice' => LivretRepository::forApprentice($id),
            'tutor'      => LivretRepository::forTutor($id),
            'trainer'    => LivretRepository::forTrainer($id),
            default      => [],
        };

        $stats = $role === 'admin' ? [
            'livrets'    => (int) Db::scalar('SELECT COUNT(*) FROM livrets'),
            'users'      => (int) Db::scalar('SELECT COUNT(*) FROM users WHERE is_active = 1'),
            'promotions' => (int) Db::scalar("SELECT COUNT(*) FROM promotions WHERE status = 'active'"),
        ] : null;

        return $this->view('dashboard/index', [
            'title'   => __('dashboard.title'),
            'user'    => $user,
            'livrets' => $livrets,
            'stats'   => $stats,
        ]);
    }
}
