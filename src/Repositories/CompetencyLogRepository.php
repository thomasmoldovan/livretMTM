<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S3a — competency evaluation log, one row per module (M1..M10). Trainer-authored.
 */
final class CompetencyLogRepository
{
    /** @return array<int, array{eval_date: ?string, note: ?string}> competency_id => row */
    public static function forLivret(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT competency_id, eval_date, note FROM livret_competency_log WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['competency_id']] = ['eval_date' => $row['eval_date'], 'note' => $row['note']];
        }
        return $out;
    }

    /** @param array<int, array{eval_date: ?string, note: ?string}> $rows */
    public static function save(int $livretId, array $rows): void
    {
        foreach ($rows as $competencyId => $data) {
            Db::execute(
                'INSERT INTO livret_competency_log (livret_id, competency_id, eval_date, note) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE eval_date = VALUES(eval_date), note = VALUES(note)',
                [$livretId, $competencyId, $data['eval_date'] ?: null, $data['note'] ?: null],
            );
        }
    }
}
