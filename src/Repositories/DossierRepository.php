<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S3c — problem-framing dossier (CCP 1 & 3 only). Three independent authors
 * write to the same row: apprentice (context/problematic), tutor (opinion/
 * remarks), trainer (opinion/remarks) — each save*() only touches its own
 * columns via ON DUPLICATE KEY UPDATE.
 */
final class DossierRepository
{
    public const CCP_NUMBERS = [1, 3];

    /** @return array<int, array<string, mixed>> ccp_no => row */
    public static function forLivret(int $livretId): array
    {
        $rows = Db::fetchAll('SELECT * FROM livret_dossier WHERE livret_id = ?', [$livretId]);

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['ccp_no']] = $row;
        }
        return $out;
    }

    /** @param array<int, array{context_text: ?string, problematic_text: ?string}> $rows */
    public static function saveApprentice(int $livretId, array $rows): void
    {
        foreach ($rows as $ccpNo => $data) {
            Db::execute(
                'INSERT INTO livret_dossier (livret_id, ccp_no, context_text, problematic_text) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE context_text = VALUES(context_text), problematic_text = VALUES(problematic_text)',
                [$livretId, $ccpNo, $data['context_text'] ?: null, $data['problematic_text'] ?: null],
            );
        }
    }

    /** @param array<int, array{tutor_opinion: ?string, tutor_remarks: ?string}> $rows */
    public static function saveTutor(int $livretId, array $rows): void
    {
        foreach ($rows as $ccpNo => $data) {
            Db::execute(
                'INSERT INTO livret_dossier (livret_id, ccp_no, tutor_opinion, tutor_remarks) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE tutor_opinion = VALUES(tutor_opinion), tutor_remarks = VALUES(tutor_remarks)',
                [$livretId, $ccpNo, $data['tutor_opinion'] ?: null, $data['tutor_remarks'] ?: null],
            );
        }
    }

    /** @param array<int, array{trainer_opinion: ?string, trainer_remarks: ?string}> $rows */
    public static function saveTrainer(int $livretId, array $rows): void
    {
        foreach ($rows as $ccpNo => $data) {
            Db::execute(
                'INSERT INTO livret_dossier (livret_id, ccp_no, trainer_opinion, trainer_remarks) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE trainer_opinion = VALUES(trainer_opinion), trainer_remarks = VALUES(trainer_remarks)',
                [$livretId, $ccpNo, $data['trainer_opinion'] ?: null, $data['trainer_remarks'] ?: null],
            );
        }
    }
}
