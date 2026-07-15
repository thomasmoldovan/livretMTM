<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * S5 — transversal activities (BAT 1..5): date + acquired per module, plus a
 * single trainer comment for the whole section. Trainer-authored.
 */
final class TransversalRepository
{
    /** @return array<int, array{bat_date: ?string, acquired: ?int}> bat_id => row */
    public static function forLivret(int $livretId): array
    {
        $rows = Db::fetchAll(
            'SELECT bat_id, bat_date, acquired FROM livret_transversal WHERE livret_id = ?',
            [$livretId],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['bat_id']] = [
                'bat_date' => $row['bat_date'],
                'acquired' => $row['acquired'] === null ? null : (int) $row['acquired'],
            ];
        }
        return $out;
    }

    public static function comment(int $livretId): ?string
    {
        return Db::scalar('SELECT trainer_comment FROM livret_transversal_meta WHERE livret_id = ?', [$livretId]);
    }

    /** @param array<int, array{bat_date: ?string, acquired: ?int}> $rows */
    public static function save(int $livretId, array $rows, ?string $trainerComment): void
    {
        foreach ($rows as $batId => $data) {
            Db::execute(
                'INSERT INTO livret_transversal (livret_id, bat_id, bat_date, acquired) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE bat_date = VALUES(bat_date), acquired = VALUES(acquired)',
                [$livretId, $batId, $data['bat_date'] ?: null, $data['acquired']],
            );
        }

        Db::execute(
            'INSERT INTO livret_transversal_meta (livret_id, trainer_comment) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE trainer_comment = VALUES(trainer_comment)',
            [$livretId, $trainerComment ?: null],
        );
    }
}
