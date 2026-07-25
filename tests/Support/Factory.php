<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Db;

/**
 * Minimal fixture builders. Everything returns the new row's id.
 */
final class Factory
{
    public const PASSWORD = 'correct-horse-battery';

    private static int $sequence = 0;

    /**
     * @param array<string, mixed> $attributes
     */
    public static function user(string $role = 'apprentice', array $attributes = []): int
    {
        $n = ++self::$sequence;

        $attributes += [
            'email'      => $role . $n . '@example.test',
            'password'   => self::PASSWORD,
            'first_name' => ucfirst($role),
            'last_name'  => 'User' . $n,
            'is_active'  => 1,
        ];

        // A deliberately cheap cost: fixtures are created by the hundreds and
        // the algorithm itself is verified against the real cost elsewhere.
        $hash = $attributes['password'] === null
            ? null
            : password_hash((string) $attributes['password'], PASSWORD_BCRYPT, ['cost' => 4]);

        Db::execute(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $attributes['email'],
                $hash,
                $attributes['first_name'],
                $attributes['last_name'],
                $role,
                (int) $attributes['is_active'],
            ],
        );

        return Db::lastInsertId();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function promotion(array $attributes = []): int
    {
        $n = ++self::$sequence;

        $attributes += [
            'label'      => 'Promotion ' . $n,
            'year'       => 2026,
            'start_date' => null,
            'end_date'   => null,
            'status'     => 'active',
        ];

        Db::execute(
            'INSERT INTO promotions (label, year, start_date, end_date, status) VALUES (?, ?, ?, ?, ?)',
            [
                $attributes['label'],
                (int) $attributes['year'],
                $attributes['start_date'],
                $attributes['end_date'],
                $attributes['status'],
            ],
        );

        return Db::lastInsertId();
    }

    /**
     * Create a livret plus the three users it links, unless ids are supplied.
     *
     * @param array<string, mixed> $attributes
     * @return array{id: int, promotion_id: int, apprentice_id: int, tutor_id: int, trainer_id: int}
     */
    public static function livret(array $attributes = []): array
    {
        $promotionId  = (int) ($attributes['promotion_id'] ?? self::promotion());
        $apprenticeId = (int) ($attributes['apprentice_id'] ?? self::user('apprentice'));
        $tutorId      = (int) ($attributes['tutor_id'] ?? self::user('tutor'));
        $trainerId    = (int) ($attributes['trainer_id'] ?? self::user('trainer'));

        Db::execute(
            'INSERT INTO livrets (promotion_id, apprentice_user_id, tutor_user_id, trainer_user_id, company_name, contract_type, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $promotionId,
                $apprenticeId,
                $tutorId,
                $trainerId,
                $attributes['company_name'] ?? 'ACME SA',
                $attributes['contract_type'] ?? 'Apprentissage',
                $attributes['status'] ?? 'in_progress',
            ],
        );

        return [
            'id'            => Db::lastInsertId(),
            'promotion_id'  => $promotionId,
            'apprentice_id' => $apprenticeId,
            'tutor_id'      => $tutorId,
            'trainer_id'    => $trainerId,
        ];
    }
}
