<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S2 — behavior grid (18 criteria x 3 moments) + per-moment "renseigné par"
 * (date/name). Tutor-authored.
 */
final class BehaviorRepository
{
    public const MOMENTS = ['debut', 'en_cours', 'fin'];

    /** @return array<int, array<string, string>> criterion_id => [moment => level] */
    public static function ratings(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT criterion_id, moment, level FROM livret_behavior_ratings WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['criterion_id']][$row['moment']] = $row['level'];
        }
        return $out;
    }

    /** @return array<string, array{filled_on: ?string, filled_name: ?string}> */
    public static function moments(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT moment, filled_on, filled_name FROM livret_behavior_moments WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[$row['moment']] = ['filled_on' => $row['filled_on'], 'filled_name' => $row['filled_name']];
        }
        return $out;
    }

    /**
     * @param array<int, array<string, ?string>> $ratings criterion_id => [moment => level]
     * @param array<string, array{filled_on: ?string, filled_name: ?string}> $moments
     */
    public static function save(int $livretId, array $ratings, array $moments): void
    {
        foreach ($ratings as $criterionId => $byMoment) {
            foreach ($byMoment as $moment => $level) {
                if (!in_array($moment, self::MOMENTS, true) || $level === null) {
                    continue;
                }
                Db::execute(
                    'INSERT INTO livret_behavior_ratings (livret_id, criterion_id, moment, level) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE level = VALUES(level)',
                    [$livretId, $criterionId, $moment, $level],
                );
            }
        }

        foreach (self::MOMENTS as $moment) {
            $m = $moments[$moment] ?? ['filled_on' => null, 'filled_name' => null];
            Db::execute(
                'INSERT INTO livret_behavior_moments (livret_id, moment, filled_on, filled_name) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE filled_on = VALUES(filled_on), filled_name = VALUES(filled_name)',
                [$livretId, $moment, $m['filled_on'] ?: null, $m['filled_name'] ?: null],
            );
        }
    }
}
