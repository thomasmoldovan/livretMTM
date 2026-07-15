<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Central view/edit-access policy for livrets (REQUIREMENTS §2.2/§3.9):
 * apprentice sees "own only", tutor/trainer see "assigned", admin sees "all".
 * Edit rights are per-section (and, where two roles share a page, per-part)
 * ownership, per §3.9's authorship matrix. Validation-lock enforcement
 * (§4.3) arrives in Phase 5.
 */
final class Authorizer
{
    /**
     * Section (and, for sections with independently-authored parts, part) ->
     * the role(s) allowed to edit. Admin is always allowed and is not listed.
     * S0 is intentionally absent: it has no edit form in Phase 4.
     *
     * @var array<string, array<string, list<string>>>
     */
    private const OWNERS = [
        's2'  => ['default' => ['tutor']],
        's3a' => ['default' => ['trainer']],
        's3b' => ['default' => ['trainer']],
        's3c' => [
            'apprentice' => ['apprentice'],
            'tutor'      => ['tutor'],
            'trainer'    => ['trainer'],
        ],
        's4'  => [
            'activities' => ['apprentice', 'tutor'],
            'comment'    => ['tutor'],
        ],
        's5'  => ['default' => ['trainer']],
        's6'  => [
            'trainer' => ['trainer'],
            'tutor'   => ['tutor'],
        ],
        's7'  => ['default' => ['trainer']],
    ];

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

    /**
     * @param array{id: int|string, role: string} $user
     * @param array{apprentice_user_id: int|string, tutor_user_id: int|string, trainer_user_id: int|string, status: string} $livret
     */
    public static function canEdit(array $user, array $livret, string $section, string $part = 'default'): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }

        if (in_array($livret['status'], ['completed', 'archived'], true)) {
            return false;
        }

        if (!self::canView($user, $livret)) {
            return false;
        }

        return in_array($user['role'], self::OWNERS[$section][$part] ?? [], true);
    }
}
