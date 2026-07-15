<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Admin cohort (promotion) management.
 */
final class PromotionController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/promotions/index', [
            'title'      => __('admin.promotions.title'),
            'promotions' => Db::fetchAll('SELECT * FROM promotions ORDER BY year DESC, label'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('admin/promotions/create', [
            'title'  => __('admin.promotions.create_title'),
            'old'    => Session::getFlash('old', []),
            'errors' => Session::getFlash('errors', []),
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request);

        $data = $this->collectInput($request);
        $errors = $this->validate($data);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            return $this->redirect('/admin/promotions/create');
        }

        Db::execute(
            'INSERT INTO promotions (label, year, start_date, end_date) VALUES (?, ?, ?, ?)',
            [$data['label'], $data['year'], $data['start_date'] ?: null, $data['end_date'] ?: null],
        );

        Session::flash('success', __('admin.promotions.created'));
        return $this->redirect('/admin/promotions');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->view('admin/promotions/edit', [
            'title'      => __('admin.promotions.edit_title'),
            'promotion'  => $this->findPromotion($id),
            'old'        => Session::getFlash('old', []),
            'errors'     => Session::getFlash('errors', []),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request);

        $promotion = $this->findPromotion($id);
        $data = $this->collectInput($request);
        $errors = $this->validate($data);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            return $this->redirect('/admin/promotions/' . $promotion['id'] . '/edit');
        }

        Db::execute(
            'UPDATE promotions SET label = ?, year = ?, start_date = ?, end_date = ? WHERE id = ?',
            [$data['label'], $data['year'], $data['start_date'] ?: null, $data['end_date'] ?: null, $promotion['id']],
        );

        Session::flash('success', __('admin.promotions.updated'));
        return $this->redirect('/admin/promotions');
    }

    public function toggleStatus(Request $request, string $id): Response
    {
        Csrf::verify($request);

        $promotion = $this->findPromotion($id);
        $next = $promotion['status'] === 'active' ? 'archived' : 'active';

        Db::execute('UPDATE promotions SET status = ? WHERE id = ?', [$next, $promotion['id']]);

        Session::flash('success', __('admin.promotions.updated'));
        return $this->redirect('/admin/promotions');
    }

    /** @return array<string, mixed> */
    private function findPromotion(string $id): array
    {
        $promotion = Db::fetch('SELECT * FROM promotions WHERE id = ?', [(int) $id]);
        if ($promotion === null) {
            throw HttpException::notFound();
        }

        return $promotion;
    }

    /** @return array<string, mixed> */
    private function collectInput(Request $request): array
    {
        return [
            'label'      => trim((string) $request->input('label', '')),
            'year'       => trim((string) $request->input('year', '')),
            'start_date' => trim((string) $request->input('start_date', '')),
            'end_date'   => trim((string) $request->input('end_date', '')),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function validate(array $data): array
    {
        $errors = [];

        if ($data['label'] === '') {
            $errors[] = __('admin.promotions.missing_label');
        }

        if (!ctype_digit($data['year']) || (int) $data['year'] < 2000 || (int) $data['year'] > 2100) {
            $errors[] = __('admin.promotions.invalid_year');
        }

        foreach (['start_date', 'end_date'] as $field) {
            if ($data[$field] !== '' && !$this->isValidDate($data[$field])) {
                $errors[] = __('admin.promotions.invalid_date');
                break;
            }
        }

        return $errors;
    }

    private function isValidDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}
