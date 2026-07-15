<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S3b — CCP evaluation (one row per CCP 1..3): date, trainer comment, %
 * acquisition. Trainer-authored.
 */
final class CcpEvalRepository
{
    /** @return array<int, array{eval_date: ?string, trainer_comment: ?string, acquisition_pct: ?int}> ccp_no => row */
    public static function forLivret(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT ccp_no, eval_date, trainer_comment, acquisition_pct FROM livret_ccp_eval WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['ccp_no']] = [
                'eval_date'       => $row['eval_date'],
                'trainer_comment' => $row['trainer_comment'],
                'acquisition_pct' => $row['acquisition_pct'] === null ? null : (int) $row['acquisition_pct'],
            ];
        }
        return $out;
    }

    /** @param array<int, array{eval_date: ?string, trainer_comment: ?string, acquisition_pct: ?int}> $rows */
    public static function save(int $livretId, array $rows): void
    {
        foreach ($rows as $ccpNo => $data) {
            Db::execute(
                'INSERT INTO livret_ccp_eval (livret_id, ccp_no, eval_date, trainer_comment, acquisition_pct) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE eval_date = VALUES(eval_date), trainer_comment = VALUES(trainer_comment), acquisition_pct = VALUES(acquisition_pct)',
                [$livretId, $ccpNo, $data['eval_date'] ?: null, $data['trainer_comment'] ?: null, $data['acquisition_pct']],
            );
        }
    }
}
