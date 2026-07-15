<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\BehaviorRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\CcpEvalRepository;
use App\Repositories\CompanyActivityRepository;
use App\Repositories\CompetencyLogRepository;
use App\Repositories\DossierRepository;
use App\Repositories\FinalEvalRepository;
use App\Repositories\LivretRepository;
use App\Repositories\ReviewMeetingRepository;
use App\Repositories\TransversalRepository;
use App\Services\Authorizer;
use DateTime;

/**
 * Livret overview + section forms for the three linked roles (apprentice
 * self-view, assigned tutor/trainer) and admin (sees/edits any). Each
 * section's authorship follows REQUIREMENTS §3.9, enforced by
 * Authorizer::canEdit(); validation/locking (Phase 5) is not yet wired in,
 * so sections stay editable (per role) until then.
 */
final class LivretController extends Controller
{
    public const SECTION_KEYS = ['s0', 's2', 's3a', 's3b', 's3c', 's4', 's5', 's6', 's7'];

    private const LEVELS   = ['minus', 'mid', 'plus'];
    private const OPINIONS = ['favorable', 'a_ajuster', 'defavorable'];

    public function show(Request $request, string $id): Response
    {
        return $this->view('livret/show', [
            'title'    => __('livret.overview_title'),
            'livret'   => $this->loadLivret($id),
            'sections' => self::SECTION_KEYS,
        ]);
    }

    public function section(Request $request, string $id, string $key): Response
    {
        if (!in_array($key, self::SECTION_KEYS, true)) {
            throw HttpException::notFound();
        }

        $livret = $this->loadLivret($id);
        $user   = Auth::user();

        $data = match ($key) {
            's0'  => $this->dataS0($livret),
            's2'  => $this->dataS2($livret, $user),
            's3a' => $this->dataS3a($livret, $user),
            's3b' => $this->dataS3b($livret, $user),
            's3c' => $this->dataS3c($livret, $user),
            's4'  => $this->dataS4($livret, $user),
            's5'  => $this->dataS5($livret, $user),
            's6'  => $this->dataS6($livret, $user),
            's7'  => $this->dataS7($livret, $user),
        };

        return $this->view('livret/section', [
            'title'  => __('sections.' . $key . '.title'),
            'livret' => $livret,
            'key'    => $key,
        ] + $data);
    }

    public function saveSection(Request $request, string $id, string $key): Response
    {
        Csrf::verify($request);

        if (!in_array($key, self::SECTION_KEYS, true) || $key === 's0') {
            throw HttpException::notFound();
        }

        $livret = $this->loadLivret($id);
        $user   = Auth::user();
        if ($user === null) {
            throw HttpException::forbidden();
        }

        match ($key) {
            's2'  => $this->saveS2($request, $livret, $user),
            's3a' => $this->saveS3a($request, $livret, $user),
            's3b' => $this->saveS3b($request, $livret, $user),
            's3c' => $this->saveS3c($request, $livret, $user),
            's4'  => $this->saveS4($request, $livret, $user),
            's5'  => $this->saveS5($request, $livret, $user),
            's6'  => $this->saveS6($request, $livret, $user),
            's7'  => $this->saveS7($request, $livret, $user),
        };

        Session::flash('success', __('livret.saved'));
        return $this->redirect('/livrets/' . $livret['id'] . '/' . $key);
    }

    // ------------------------------------------------------------------
    // S0 — identity (read-only recap; no edit form in Phase 4)
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @return array<string, mixed>
     */
    private function dataS0(array $livret): array
    {
        return [];
    }

    // ------------------------------------------------------------------
    // S2 — behavior grid
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS2(array $livret, ?array $user): array
    {
        $criteria = CatalogRepository::behaviorCriteria();
        $grouped  = [];
        foreach ($criteria as $c) {
            $grouped[$c['group_key']][] = $c;
        }

        return [
            'groups'  => $grouped,
            'ratings' => BehaviorRepository::ratings((int) $livret['id']),
            'moments' => BehaviorRepository::moments((int) $livret['id']),
            'canEdit' => $user !== null && Authorizer::canEdit($user, $livret, 's2'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS2(Request $request, array $livret, array $user): void
    {
        if (!Authorizer::canEdit($user, $livret, 's2')) {
            throw HttpException::forbidden();
        }

        $criteriaIds = array_column(CatalogRepository::behaviorCriteria(), 'id');

        $ratingsIn = is_array($request->post['ratings'] ?? null) ? $request->post['ratings'] : [];
        $ratings   = [];
        foreach ($ratingsIn as $criterionId => $byMoment) {
            if (!in_array((int) $criterionId, $criteriaIds, true) || !is_array($byMoment)) {
                continue;
            }
            foreach ($byMoment as $moment => $level) {
                if (!in_array($moment, BehaviorRepository::MOMENTS, true)) {
                    continue;
                }
                $level = $level === '' ? null : $level;
                if ($level !== null && !in_array($level, self::LEVELS, true)) {
                    continue;
                }
                $ratings[(int) $criterionId][$moment] = $level;
            }
        }

        $momentsIn  = is_array($request->post['moments'] ?? null) ? $request->post['moments'] : [];
        $momentsOut = [];
        foreach (BehaviorRepository::MOMENTS as $moment) {
            $m = is_array($momentsIn[$moment] ?? null) ? $momentsIn[$moment] : [];
            $momentsOut[$moment] = [
                'filled_on'   => $this->parseDate((string) ($m['filled_on'] ?? '')),
                'filled_name' => $this->cleanText((string) ($m['filled_name'] ?? '')),
            ];
        }

        BehaviorRepository::save((int) $livret['id'], $ratings, $momentsOut);
    }

    // ------------------------------------------------------------------
    // S3a — competency log
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS3a(array $livret, ?array $user): array
    {
        return [
            'competenciesByCcp' => $this->competenciesByCcp(),
            'log'               => CompetencyLogRepository::forLivret((int) $livret['id']),
            'canEdit'           => $user !== null && Authorizer::canEdit($user, $livret, 's3a'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS3a(Request $request, array $livret, array $user): void
    {
        if (!Authorizer::canEdit($user, $livret, 's3a')) {
            throw HttpException::forbidden();
        }

        $competencyIds = array_column(CatalogRepository::competencies(), 'id');
        $in            = is_array($request->post['log'] ?? null) ? $request->post['log'] : [];

        $rows = [];
        foreach ($competencyIds as $competencyId) {
            $data = is_array($in[$competencyId] ?? null) ? $in[$competencyId] : [];
            $rows[(int) $competencyId] = [
                'eval_date' => $this->parseDate((string) ($data['eval_date'] ?? '')),
                'note'      => $this->cleanText((string) ($data['note'] ?? '')),
            ];
        }

        CompetencyLogRepository::save((int) $livret['id'], $rows);
    }

    // ------------------------------------------------------------------
    // S3b — CCP evaluation
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS3b(array $livret, ?array $user): array
    {
        return [
            'competenciesByCcp' => $this->competenciesByCcp(),
            'rows'              => CcpEvalRepository::forLivret((int) $livret['id']),
            'canEdit'           => $user !== null && Authorizer::canEdit($user, $livret, 's3b'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS3b(Request $request, array $livret, array $user): void
    {
        if (!Authorizer::canEdit($user, $livret, 's3b')) {
            throw HttpException::forbidden();
        }

        $in   = is_array($request->post['ccp'] ?? null) ? $request->post['ccp'] : [];
        $rows = [];
        foreach ([1, 2, 3] as $ccpNo) {
            $data = is_array($in[$ccpNo] ?? null) ? $in[$ccpNo] : [];
            $rows[$ccpNo] = [
                'eval_date'       => $this->parseDate((string) ($data['eval_date'] ?? '')),
                'trainer_comment' => $this->cleanText((string) ($data['trainer_comment'] ?? '')),
                'acquisition_pct' => $this->parsePercent($data['acquisition_pct'] ?? null),
            ];
        }

        CcpEvalRepository::save((int) $livret['id'], $rows);
    }

    // ------------------------------------------------------------------
    // S3c — problem-framing dossier (CCP 1 & 3)
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS3c(array $livret, ?array $user): array
    {
        return [
            'dossier'           => DossierRepository::forLivret((int) $livret['id']),
            'canEditApprentice' => $user !== null && Authorizer::canEdit($user, $livret, 's3c', 'apprentice'),
            'canEditTutor'      => $user !== null && Authorizer::canEdit($user, $livret, 's3c', 'tutor'),
            'canEditTrainer'    => $user !== null && Authorizer::canEdit($user, $livret, 's3c', 'trainer'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS3c(Request $request, array $livret, array $user): void
    {
        $part = (string) $request->input('part', '');

        if (!Authorizer::canEdit($user, $livret, 's3c', $part)) {
            throw HttpException::forbidden();
        }

        $in   = is_array($request->post['dossier'] ?? null) ? $request->post['dossier'] : [];
        $rows = [];
        foreach (DossierRepository::CCP_NUMBERS as $ccpNo) {
            $rows[$ccpNo] = is_array($in[$ccpNo] ?? null) ? $in[$ccpNo] : [];
        }

        match ($part) {
            'apprentice' => DossierRepository::saveApprentice((int) $livret['id'], array_map(
                fn (array $d): array => [
                    'context_text'     => $this->cleanText((string) ($d['context_text'] ?? '')),
                    'problematic_text' => $this->cleanText((string) ($d['problematic_text'] ?? '')),
                ],
                $rows,
            )),
            'tutor' => DossierRepository::saveTutor((int) $livret['id'], array_map(
                fn (array $d): array => [
                    'tutor_opinion' => $this->parseOpinion($d['tutor_opinion'] ?? null),
                    'tutor_remarks' => $this->cleanText((string) ($d['tutor_remarks'] ?? '')),
                ],
                $rows,
            )),
            'trainer' => DossierRepository::saveTrainer((int) $livret['id'], array_map(
                fn (array $d): array => [
                    'trainer_opinion' => $this->parseOpinion($d['trainer_opinion'] ?? null),
                    'trainer_remarks' => $this->cleanText((string) ($d['trainer_remarks'] ?? '')),
                ],
                $rows,
            )),
            default => throw HttpException::forbidden(),
        };
    }

    // ------------------------------------------------------------------
    // S4 — company activities (per CCP)
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS4(array $livret, ?array $user): array
    {
        return [
            'activities'        => CompanyActivityRepository::activities((int) $livret['id']),
            'comments'          => CompanyActivityRepository::comments((int) $livret['id']),
            'canEditActivities' => $user !== null && Authorizer::canEdit($user, $livret, 's4', 'activities'),
            'canEditComment'    => $user !== null && Authorizer::canEdit($user, $livret, 's4', 'comment'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS4(Request $request, array $livret, array $user): void
    {
        $part = (string) $request->input('part', '');

        if (!Authorizer::canEdit($user, $livret, 's4', $part)) {
            throw HttpException::forbidden();
        }

        if ($part === 'activities') {
            $ccpNo = (int) $request->input('ccp_no', 0);
            if (!in_array($ccpNo, CompanyActivityRepository::CCP_NUMBERS, true)) {
                throw HttpException::notFound();
            }

            $rowsIn = is_array($request->post['rows'] ?? null) ? $request->post['rows'] : [];
            $rows   = [];
            foreach ($rowsIn as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rows[] = [
                    'activity_text' => (string) ($row['activity_text'] ?? ''),
                    'means_text'    => (string) ($row['means_text'] ?? ''),
                ];
            }

            CompanyActivityRepository::saveActivities((int) $livret['id'], $ccpNo, $rows);
            return;
        }

        if ($part === 'comment') {
            $in = is_array($request->post['comments'] ?? null) ? $request->post['comments'] : [];
            foreach (CompanyActivityRepository::CCP_NUMBERS as $ccpNo) {
                CompanyActivityRepository::saveComment(
                    (int) $livret['id'],
                    $ccpNo,
                    $this->cleanText((string) ($in[$ccpNo] ?? '')),
                );
            }
            return;
        }

        throw HttpException::forbidden();
    }

    // ------------------------------------------------------------------
    // S5 — transversal activities (BAT 1..5)
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS5(array $livret, ?array $user): array
    {
        return [
            'bats'    => CatalogRepository::batModules(),
            'rows'    => TransversalRepository::forLivret((int) $livret['id']),
            'comment' => TransversalRepository::comment((int) $livret['id']),
            'canEdit' => $user !== null && Authorizer::canEdit($user, $livret, 's5'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS5(Request $request, array $livret, array $user): void
    {
        if (!Authorizer::canEdit($user, $livret, 's5')) {
            throw HttpException::forbidden();
        }

        $batIds = array_column(CatalogRepository::batModules(), 'id');
        $in     = is_array($request->post['transversal'] ?? null) ? $request->post['transversal'] : [];

        $rows = [];
        foreach ($batIds as $batId) {
            $data = is_array($in[$batId] ?? null) ? $in[$batId] : [];
            $rows[(int) $batId] = [
                'bat_date' => $this->parseDate((string) ($data['bat_date'] ?? '')),
                'acquired' => $this->parseBool($data['acquired'] ?? null),
            ];
        }

        TransversalRepository::save(
            (int) $livret['id'],
            $rows,
            $this->cleanText((string) $request->input('trainer_comment', '')),
        );
    }

    // ------------------------------------------------------------------
    // S6 — end-of-training evaluation
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS6(array $livret, ?array $user): array
    {
        return [
            'competencies'   => CatalogRepository::competencies(),
            'ratings'        => FinalEvalRepository::ratings((int) $livret['id']),
            'comments'       => FinalEvalRepository::comments((int) $livret['id']),
            'canEditTrainer' => $user !== null && Authorizer::canEdit($user, $livret, 's6', 'trainer'),
            'canEditTutor'   => $user !== null && Authorizer::canEdit($user, $livret, 's6', 'tutor'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS6(Request $request, array $livret, array $user): void
    {
        $part = (string) $request->input('part', '');

        if (!in_array($part, ['trainer', 'tutor'], true) || !Authorizer::canEdit($user, $livret, 's6', $part)) {
            throw HttpException::forbidden();
        }

        $competencyIds = array_column(CatalogRepository::competencies(), 'id');
        $in            = is_array($request->post['ratings'] ?? null) ? $request->post['ratings'] : [];

        $acquired = [];
        foreach ($competencyIds as $competencyId) {
            $acquired[(int) $competencyId] = $this->parseBool($in[$competencyId] ?? null);
        }

        $comment = $this->cleanText((string) $request->input('comment', ''));

        if ($part === 'trainer') {
            FinalEvalRepository::saveTrainer((int) $livret['id'], $acquired, $comment);
        } else {
            FinalEvalRepository::saveTutor((int) $livret['id'], $acquired, $comment);
        }
    }

    // ------------------------------------------------------------------
    // S7 — review meetings
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed>|null $user
     * @return array<string, mixed>
     */
    private function dataS7(array $livret, ?array $user): array
    {
        return [
            'meetings' => ReviewMeetingRepository::forLivret((int) $livret['id']),
            'canEdit'  => $user !== null && Authorizer::canEdit($user, $livret, 's7'),
        ];
    }

    /**
     * @param array<string, mixed> $livret
     * @param array<string, mixed> $user
     */
    private function saveS7(Request $request, array $livret, array $user): void
    {
        if (!Authorizer::canEdit($user, $livret, 's7')) {
            throw HttpException::forbidden();
        }

        $in   = is_array($request->post['meetings'] ?? null) ? $request->post['meetings'] : [];
        $rows = [];
        foreach (ReviewMeetingRepository::MOMENTS as $moment) {
            $data = is_array($in[$moment] ?? null) ? $in[$moment] : [];
            $rows[$moment] = [
                'meeting_date'     => $this->parseDate((string) ($data['meeting_date'] ?? '')),
                'assessment_text'  => $this->cleanText((string) ($data['assessment_text'] ?? '')),
                'action_plan_text' => $this->cleanText((string) ($data['action_plan_text'] ?? '')),
            ];
        }

        ReviewMeetingRepository::save((int) $livret['id'], $rows);
    }

    // ------------------------------------------------------------------
    // Shared helpers
    // ------------------------------------------------------------------

    /** @return array<int, list<array<string, mixed>>> */
    private function competenciesByCcp(): array
    {
        $byCcp = [];
        foreach (CatalogRepository::competencies() as $c) {
            $byCcp[$c['ccp_no']][] = $c;
        }
        return $byCcp;
    }

    private function cleanText(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $date = DateTime::createFromFormat('Y-m-d', $value);
        return ($date !== false && $date->format('Y-m-d') === $value) ? $value : null;
    }

    private function parsePercent(mixed $value): ?int
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '' || !ctype_digit($value)) {
            return null;
        }
        return max(0, min(100, (int) $value));
    }

    private function parseBool(mixed $value): ?int
    {
        return match ($value) {
            '1' => 1,
            '0' => 0,
            default => null,
        };
    }

    private function parseOpinion(mixed $value): ?string
    {
        return in_array($value, self::OPINIONS, true) ? $value : null;
    }

    /** @return array<string, mixed> */
    private function loadLivret(string $id): array
    {
        $livret = LivretRepository::find((int) $id);
        if ($livret === null) {
            throw HttpException::notFound();
        }

        $user = Auth::user();
        if ($user === null || !Authorizer::canView($user, $livret)) {
            throw HttpException::forbidden();
        }

        return $livret;
    }
}
