<?php

/**
 * PHPUnit bootstrap.
 *
 * Boots the application against a dedicated *test* database (never the
 * development one), then rebuilds that schema from scratch by running the real
 * migration + seed pipeline, so the suite always runs against the current SQL.
 *
 * Connection settings come from the environment (DB_HOST/DB_PORT/DB_USER/
 * DB_PASSWORD, or a local .env), but the schema name is always forced to a
 * "_test" suffix — or to DB_TEST_NAME when set.
 */

declare(strict_types=1);

// Buffer output from the very first byte. PHPUnit writes progress to STDOUT,
// and PHP refuses to start or regenerate a session once headers are "sent",
// which under the CLI SAPI means "once anything has been written".
ob_start();

require dirname(__DIR__) . '/vendor/autoload.php';

// ---------------------------------------------------------------------------
// Sessions — file backed, isolated to a scratch directory.
// ---------------------------------------------------------------------------
$sessionPath = sys_get_temp_dir() . '/livret-mems-test-sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0o777, true);
}
ini_set('session.save_path', $sessionPath);
ini_set('session.use_strict_mode', '1');

// ---------------------------------------------------------------------------
// Test environment. Set before Config::boot(); phpdotenv is immutable, so a
// developer's .env can never override these.
// ---------------------------------------------------------------------------
$devDbName  = (string) (getenv('DB_NAME') ?: 'livret_mems');
$testDbName = (string) (getenv('DB_TEST_NAME') ?: $devDbName . '_test');

$testEnv = [
    'APP_NAME'  => 'Livret MEM (tests)',
    'APP_ENV'   => 'testing',
    'APP_DEBUG' => 'false',
    'APP_URL'   => 'http://localhost/livret/public',
    'DB_HOST'   => (string) (getenv('DB_HOST') ?: '127.0.0.1'),
    'DB_PORT'   => (string) (getenv('DB_PORT') ?: '3306'),
    'DB_NAME'   => $testDbName,
    'DB_USER'   => (string) (getenv('DB_USER') ?: 'root'),
    'DB_PASSWORD' => (string) (getenv('DB_PASSWORD') ?: ''),
    'SESSION_LIFETIME' => '120',
    'SESSION_PATH'     => '/',
    'SESSION_DOMAIN'   => '',
    'SEED_ADMIN_EMAIL'    => 'seed-admin@example.test',
    'SEED_ADMIN_PASSWORD' => 'seed-password',
];

foreach ($testEnv as $key => $value) {
    $_ENV[$key]    = $value;
    $_SERVER[$key] = $value;
}

if (str_ends_with($testDbName, '_test') === false && getenv('DB_TEST_NAME') === false) {
    fwrite(STDERR, "Refusing to run: test database name must end in _test.\n");
    exit(1);
}

App\Core\Config::boot(base_path());

// ---------------------------------------------------------------------------
// Rebuild the schema with the real migration runner (drop → migrate → seed).
//
// database/migrate.php reads $argv from the scope it is included in, so the
// variable below is what it sees.
// ---------------------------------------------------------------------------
$argv = ['migrate.php', '--fresh'];

ob_start();
require dirname(__DIR__) . '/database/migrate.php';
ob_end_clean();

Tests\Support\TestDb::prime();
