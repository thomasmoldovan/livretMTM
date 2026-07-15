<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Central view-access policy for livrets (REQUIREMENTS §2.2: apprentice sees
 * "own only", tutor/trainer see "assigned", admin sees "all"). Edit-level
 * authorization (per-section ownership + validation locks, §3.9) arrives with
 * the section forms in Phase 4/5.
 */
final class Authorizer
{
    /**
     * @param array{id: int|string, role: string} $user
     * @param array{apprentice_user_id: int|string, tutor_user_id: int|string, trainer_user_id: int|string} $livret
     */
    public static function canView(array $user, array $livret): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }

        $id = (int) $user['id'];

        return $id === (int) $livret['apprentice_user_id']
            || $id === (int) $livret['tutor_user_id']
            || $id === (int) $livret['trainer_user_id'];
    }
}
