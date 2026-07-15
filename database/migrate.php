<?php

/**
 * Tiny migration runner (CLI only).
 *
 *   php database/migrate.php           run pending migrations
 *   php database/migrate.php --seed    run pending migrations, then seeders
 *   php database/migrate.php --fresh   drop all tables, migrate, then seed
 *
 * Migrations are plain .sql files in database/migrations, applied in filename
 * order and recorded in a `migrations` table so each runs once.
 */

declare(strict_types=1);

use App\Core\Config;
use App\Core\Db;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("migrate.php is CLI-only.\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$args  = array_slice($argv, 1);
$seed  = in_array('--seed', $args, true);
$fresh = in_array('--fresh', $args, true);

$db = Config::get('db');

// 1. Ensure the database exists (connect to the server without a schema).
$serverPdo = new PDO(
    "mysql:host={$db['host']};port={$db['port']};charset={$db['charset']}",
    $db['user'],
    $db['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$serverPdo->exec(
    "CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET {$db['charset']} COLLATE {$db['collation']}"
);
echo "• database `{$db['name']}` ready\n";

$pdo = Db::connection();

// 2. Optional clean slate.
if ($fresh) {
    drop_all_tables($pdo);
    echo "• dropped all tables (--fresh)\n";
}

// 3. Migration bookkeeping table.
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS migrations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        filename VARCHAR(255) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_migrations_filename (filename)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

// 4. Apply pending migrations in filename order.
$applied = $pdo->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
$files   = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files);

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        continue;
    }

    echo "• migrating {$name} ... ";
    foreach (split_sql((string) file_get_contents($file)) as $statement) {
        $pdo->exec($statement);
    }
    $pdo->prepare('INSERT INTO migrations (filename) VALUES (?)')->execute([$name]);
    echo "done\n";
    $count++;
}
echo $count === 0 ? "• no pending migrations\n" : "• {$count} migration(s) applied\n";

// 5. Seeders (idempotent). Each seed file returns a callable(PDO): void.
if ($seed || $fresh) {
    $seeders = glob(__DIR__ . '/seeds/*.php') ?: [];
    sort($seeders);
    foreach ($seeders as $seedFile) {
        echo '• seeding ' . basename($seedFile) . "\n";
        $run = require $seedFile;
        $run($pdo);
    }
    echo "• seeding complete\n";
}

echo "✔ migrate finished\n";

// ----------------------------------------------------------------------------

/**
 * Split a .sql file into individual statements, ignoring comments.
 *
 * @return array<int, string>
 */
function split_sql(string $sql): array
{
    $sql = preg_replace('#/\*.*?\*/#s', '', $sql) ?? $sql;      // block comments
    $sql = preg_replace('#^\s*(--|\#).*$#m', '', $sql) ?? $sql; // line comments
    $parts = array_map('trim', explode(';', $sql));

    return array_values(array_filter($parts, static fn (string $p): bool => $p !== ''));
}

function drop_all_tables(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}
