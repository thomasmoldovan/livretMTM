<?php

/**
 * Seed the bootstrap administrator account (idempotent by email).
 *
 * The first admin can't be created in-app (chicken-and-egg), so it is seeded
 * here with a password. All other accounts are created by an admin in-app and
 * activated via an emailed set-password link (Phase 1+).
 *
 * Override via env: SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD.
 */

declare(strict_types=1);

return function (PDO $pdo): void {
    $email    = (string) env('SEED_ADMIN_EMAIL', 'admin@icf-atlantique.local');
    $password = (string) env('SEED_ADMIN_PASSWORD', 'admin1234');

    $existing = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $existing->execute([$email]);

    if ($existing->fetchColumn() !== false) {
        echo "    - admin already present: {$email}\n";
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    $insert->execute([
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        'Administration',
        'ICF',
        'admin',
    ]);

    echo "    - created admin {$email}\n";
    echo "    - DEV password: {$password}  (change before any real use)\n";
};
