<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S4 — company activities per CCP (repeatable rows, apprentice+tutor co-edit)
 * plus a tutor-only comment per CCP.
 */
final class CompanyActivityRepository
{
    public const CCP_NUMBERS = [1, 2, 3];

    /** @return array<int, list<array<string, mixed>>> ccp_no => ordered rows */
    public static function activities(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT * FROM livret_company_activities WHERE livret_id = ? ORDER BY ccp_no, sort, id',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['ccp_no']][] = $row;
        }
        return $out;
    }

    /** @return array<int, string> ccp_no => tutor_comment */
    public static function comments(int $livretId): array
    {
        $rows = Db::fetchAll('SELECT ccp_no, tutor_comment FROM livret_company_blocks WHERE livret_id = ?', [$livretId]);

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['ccp_no']] = (string) $row['tutor_comment'];
        }
        return $out;
    }

    /**
     * Replaces all activity rows for one CCP with the submitted set (repeatable
     * rows have no stable identity across add/remove, so replace-all is simplest
     * and correct). Blank rows (no text) are dropped.
     *
     * @param list<array{activity_text: ?string, means_text: ?string}> $rows
     */
    public static function saveActivities(int $livretId, int $ccpNo, array $rows): void
    {
        $pdo = Db::connection();
        $pdo->beginTransaction();
        try {
            Db::execute('DELETE FROM livret_company_activities WHERE livret_id = ? AND ccp_no = ?', [$livretId, $ccpNo]);

            $sort = 0;
            foreach ($rows as $row) {
                $activity = trim((string) ($row['activity_text'] ?? ''));
                $means    = trim((string) ($row['means_text'] ?? ''));
                if ($activity === '' && $means === '') {
                    continue;
                }
                $sort += 10;
                Db::execute(
                    'INSERT INTO livret_company_activities (livret_id, ccp_no, sort, activity_text, means_text) VALUES (?, ?, ?, ?, ?)',
                    [$livretId, $ccpNo, $sort, $activity ?: null, $means ?: null],
                );
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function saveComment(int $livretId, int $ccpNo, ?string $tutorComment): void
    {
        Db::execute(
            'INSERT INTO livret_company_blocks (livret_id, ccp_no, tutor_comment) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE tutor_comment = VALUES(tutor_comment)',
            [$livretId, $ccpNo, $tutorComment ?: null],
        );
    }
}
