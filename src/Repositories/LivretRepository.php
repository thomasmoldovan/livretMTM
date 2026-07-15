<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * Read access to livrets joined with promotion/apprentice/tutor/trainer names.
 * Shared by the admin livret pages and the per-role dashboard/overview pages
 * (Phase 3) to avoid re-writing the same join in multiple controllers.
 */
final class LivretRepository
{
    private const SELECT = 'SELECT l.*, p.label AS promotion_label,
            a.first_name AS apprentice_first, a.last_name AS apprentice_last, a.email AS apprentice_email,
            t.first_name AS tutor_first, t.last_name AS tutor_last, t.email AS tutor_email,
            f.first_name AS trainer_first, f.last_name AS trainer_last, f.email AS trainer_email
        FROM livrets l
        JOIN promotions p ON p.id = l.promotion_id
        JOIN users a ON a.id = l.apprentice_user_id
        JOIN users t ON t.id = l.tutor_user_id
        JOIN users f ON f.id = l.trainer_user_id';

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::fetch(self::SELECT . ' WHERE l.id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public static function forApprentice(int $userId): array
    {
        return Db::fetchAll(self::SELECT . ' WHERE l.apprentice_user_id = ? ORDER BY l.created_at DESC', [$userId]);
    }

    /** @return list<array<string, mixed>> */
    public static function forTutor(int $userId): array
    {
        return Db::fetchAll(self::SELECT . ' WHERE l.tutor_user_id = ? ORDER BY l.created_at DESC', [$userId]);
    }

    /** @return list<array<string, mixed>> */
    public static function forTrainer(int $userId): array
    {
        return Db::fetchAll(self::SELECT . ' WHERE l.trainer_user_id = ? ORDER BY l.created_at DESC', [$userId]);
    }
}
