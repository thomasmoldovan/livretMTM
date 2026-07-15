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
 * Admin livret management: create + assign apprentice/tutor/trainer, and
 * change status. Section content/navigation arrives in Phase 3+.
 */
final class LivretController extends Controller
{
    private const STATUSES = ['draft', 'in_progress', 'completed', 'archived'];

    public function index(Request $request): Response
    {
        $livrets = Db::fetchAll(
            'SELECT l.*, p.label AS promotion_label,
                    CONCAT(a.first_name, " ", a.last_name) AS apprentice_name,
                    CONCAT(t.first_name, " ", t.last_name) AS tutor_name,
                    CONCAT(f.first_name, " ", f.last_name) AS trainer_name
             FROM livrets l
             JOIN promotions p ON p.id = l.promotion_id
             JOIN users a ON a.id = l.apprentice_user_id
             JOIN users t ON t.id = l.tutor_user_id
             JOIN users f ON f.id = l.trainer_user_id
             ORDER BY l.created_at DESC',
        );

        return $this->view('admin/livrets/index', [
            'title'   => __('admin.livrets.title'),
            'livrets' => $livrets,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('admin/livrets/create', [
            'title'      => __('admin.livrets.create_title'),
            'promotions' => Db::fetchAll("SELECT id, label, year FROM promotions WHERE status = 'active' ORDER BY year DESC, label"),
            'apprentices' => Db::fetchAll(
                "SELECT id, first_name, last_name, email FROM users
                 WHERE role = 'apprentice' AND is_active = 1
                   AND id NOT IN (SELECT apprentice_user_id FROM livrets)
                 ORDER BY last_name, first_name",
            ),
            'tutors' => Db::fetchAll(
                "SELECT id, first_name, last_name, email FROM users WHERE role = 'tutor' AND is_active = 1 ORDER BY last_name, first_name",
            ),
            'trainers' => Db::fetchAll(
                "SELECT id, first_name, last_name, email FROM users WHERE role = 'trainer' AND is_active = 1 ORDER BY last_name, first_name",
            ),
            'old'    => Session::getFlash('old', []),
            'errors' => Session::getFlash('errors', []),
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request);

        $data = [
            'promotion_id'  => (string) $request->input('promotion_id', ''),
            'apprentice_id' => (string) $request->input('apprentice_id', ''),
            'tutor_id'      => (string) $request->input('tutor_id', ''),
            'trainer_id'    => (string) $request->input('trainer_id', ''),
            'company_name'  => trim((string) $request->input('company_name', '')),
            'contract_type' => trim((string) $request->input('contract_type', '')),
        ];

        $errors = $this->validate($data);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            return $this->redirect('/admin/livrets/create');
        }

        Db::execute(
            'INSERT INTO livrets (promotion_id, apprentice_user_id, tutor_user_id, trainer_user_id, company_name, contract_type, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, "draft", ?)',
            [
                (int) $data['promotion_id'],
                (int) $data['apprentice_id'],
                (int) $data['tutor_id'],
                (int) $data['trainer_id'],
                $data['company_name'] ?: null,
                $data['contract_type'] ?: null,
                Auth::id(),
            ],
        );

        Session::flash('success', __('admin.livrets.created'));
        return $this->redirect('/admin/livrets');
    }

    public function show(Request $request, string $id): Response
    {
        $livret = Db::fetch(
            'SELECT l.*, p.label AS promotion_label,
                    a.first_name AS apprentice_first, a.last_name AS apprentice_last, a.email AS apprentice_email,
                    t.first_name AS tutor_first, t.last_name AS tutor_last, t.email AS tutor_email,
                    f.first_name AS trainer_first, f.last_name AS trainer_last, f.email AS trainer_email
             FROM livrets l
             JOIN promotions p ON p.id = l.promotion_id
             JOIN users a ON a.id = l.apprentice_user_id
             JOIN users t ON t.id = l.tutor_user_id
             JOIN users f ON f.id = l.trainer_user_id
             WHERE l.id = ?',
            [(int) $id],
        );

        if ($livret === null) {
            throw HttpException::notFound();
        }

        return $this->view('admin/livrets/show', [
            'title'  => __('admin.livrets.show_title'),
            'livret' => $livret,
        ]);
    }

    public function updateStatus(Request $request, string $id): Response
    {
        Csrf::verify($request);

        $livret = Db::fetch('SELECT id, status FROM livrets WHERE id = ?', [(int) $id]);
        if ($livret === null) {
            throw HttpException::notFound();
        }

        $status = (string) $request->input('status', '');
        if (!in_array($status, self::STATUSES, true)) {
            Session::flash('error', __('admin.livrets.invalid_status'));
            return $this->redirect('/admin/livrets/' . $livret['id']);
        }

        $timestamp = match ($status) {
            'completed' => ', completed_at = NOW()',
            'archived'  => ', archived_at = NOW()',
            default     => '',
        };

        Db::execute("UPDATE livrets SET status = ?{$timestamp} WHERE id = ?", [$status, $livret['id']]);

        Session::flash('success', __('admin.livrets.updated'));
        return $this->redirect('/admin/livrets/' . $livret['id']);
    }

    /**
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function validate(array $data): array
    {
        $errors = [];

        $promotion = ctype_digit($data['promotion_id'])
            ? Db::fetch("SELECT id FROM promotions WHERE id = ? AND status = 'active'", [(int) $data['promotion_id']])
            : null;
        if ($promotion === null) {
            $errors[] = __('admin.livrets.invalid_promotion');
        }

        $apprentice = ctype_digit($data['apprentice_id'])
            ? Db::fetch(
                "SELECT id FROM users WHERE id = ? AND role = 'apprentice' AND is_active = 1
                   AND id NOT IN (SELECT apprentice_user_id FROM livrets)",
                [(int) $data['apprentice_id']],
            )
            : null;
        if ($apprentice === null) {
            $errors[] = __('admin.livrets.invalid_apprentice');
        }

        $tutor = ctype_digit($data['tutor_id'])
            ? Db::fetch("SELECT id FROM users WHERE id = ? AND role = 'tutor' AND is_active = 1", [(int) $data['tutor_id']])
            : null;
        if ($tutor === null) {
            $errors[] = __('admin.livrets.invalid_tutor');
        }

        $trainer = ctype_digit($data['trainer_id'])
            ? Db::fetch("SELECT id FROM users WHERE id = ? AND role = 'trainer' AND is_active = 1", [(int) $data['trainer_id']])
            : null;
        if ($trainer === null) {
            $errors[] = __('admin.livrets.invalid_trainer');
        }

        return $errors;
    }
}
