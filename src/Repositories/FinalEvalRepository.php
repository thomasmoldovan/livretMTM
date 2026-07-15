<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S6 — end-of-training evaluation, all 10 competencies x 2 evaluators
 * (trainer, tutor), plus one global comment per evaluator. Each save*()
 * touches only its own evaluator's columns.
 */
final class FinalEvalRepository
{
    /** @return array<int, array{trainer_acquired: ?int, tutor_acquired: ?int}> competency_id => row */
    public static function ratings(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT competency_id, trainer_acquired, tutor_acquired FROM livret_final_eval WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['competency_id']] = [
                'trainer_acquired' => $row['trainer_acquired'] === null ? null : (int) $row['trainer_acquired'],
                'tutor_acquired'   => $row['tutor_acquired'] === null ? null : (int) $row['tutor_acquired'],
            ];
        }
        return $out;
    }

    /** @return array{trainer_comment: ?string, tutor_comment: ?string} */
    public static function comments(int $livretId): array
    {
        $row = Db::fetch('SELECT trainer_comment, tutor_comment FROM livret_final_comments WHERE livret_id = ?', [$livretId]);
        return [
            'trainer_comment' => $row['trainer_comment'] ?? null,
            'tutor_comment'   => $row['tutor_comment'] ?? null,
        ];
    }

    /** @param array<int, ?int> $acquiredByCompetency */
    public static function saveTrainer(int $livretId, array $acquiredByCompetency, ?string $comment): void
    {
        foreach ($acquiredByCompetency as $competencyId => $acquired) {
            Db::execute(
                'INSERT INTO livret_final_eval (livret_id, competency_id, trainer_acquired) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE trainer_acquired = VALUES(trainer_acquired)',
                [$livretId, $competencyId, $acquired],
            );
        }

        Db::execute(
            'INSERT INTO livret_final_comments (livret_id, trainer_comment) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE trainer_comment = VALUES(trainer_comment)',
            [$livretId, $comment ?: null],
        );
    }

    /** @param array<int, ?int> $acquiredByCompetency */
    public static function saveTutor(int $livretId, array $acquiredByCompetency, ?string $comment): void
    {
        foreach ($acquiredByCompetency as $competencyId => $acquired) {
            Db::execute(
                'INSERT INTO livret_final_eval (livret_id, competency_id, tutor_acquired) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE tutor_acquired = VALUES(tutor_acquired)',
                [$livretId, $competencyId, $acquired],
            );
        }

        Db::execute(
            'INSERT INTO livret_final_comments (livret_id, tutor_comment) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE tutor_comment = VALUES(tutor_comment)',
            [$livretId, $comment ?: null],
        );
    }
}
