<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S7 — review meetings (3 fixed moments): date, assessment, action plan.
 * Trainer-authored (validation/signatures arrive in Phase 5).
 */
final class ReviewMeetingRepository
{
    public const MOMENTS = ['debut', 'mi_parcours', 'fin'];

    /** @return array<string, array{meeting_date: ?string, assessment_text: ?string, action_plan_text: ?string}> */
    public static function forLivret(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT moment, meeting_date, assessment_text, action_plan_text FROM livret_review_meetings WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[$row['moment']] = [
                'meeting_date'     => $row['meeting_date'],
                'assessment_text'  => $row['assessment_text'],
                'action_plan_text' => $row['action_plan_text'],
            ];
        }
        return $out;
    }

    /** @param array<string, array{meeting_date: ?string, assessment_text: ?string, action_plan_text: ?string}> $rows */
    public static function save(int $livretId, array $rows): void
    {
        foreach (self::MOMENTS as $moment) {
            $data = $rows[$moment] ?? null;
            if ($data === null) {
                continue;
            }
            Db::execute(
                'INSERT INTO livret_review_meetings (livret_id, moment, meeting_date, assessment_text, action_plan_text) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE meeting_date = VALUES(meeting_date), assessment_text = VALUES(assessment_text), action_plan_text = VALUES(action_plan_text)',
                [$livretId, $moment, $data['meeting_date'] ?: null, $data['assessment_text'] ?: null, $data['action_plan_text'] ?: null],
            );
        }
    }
}
