<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Db;
use PDO;

/**
 * Test-database helpers: table discovery and fast per-test truncation.
 *
 * The reference catalogs (ref_*) and the migration ledger survive truncation —
 * they are static data seeded once by the migration runner, and every section
 * page depends on them.
 */
final class TestDb
{
    /** @var list<string> */
    private static array $mutableTables = [];

    /** @var list<string> */
    private static array $allTables = [];

    /** Discover the schema once, after migrations have run. */
    public static function prime(): void
    {
        self::$allTables = array_map(
            'strval',
            Db::connection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN),
        );

        self::$mutableTables = array_values(array_filter(
            self::$allTables,
            static fn (string $table): bool
                => $table !== 'migrations' && !str_starts_with($table, 'ref_'),
        ));
    }

    /** @return list<string> */
    public static function tables(): array
    {
        return self::$allTables;
    }

    /** @return list<string> */
    public static function mutableTables(): array
    {
        return self::$mutableTables;
    }

    /** Empty every non-reference table and reset auto-increment counters. */
    public static function truncate(): void
    {
        $pdo = Db::connection();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::$mutableTables as $table) {
            $pdo->exec('TRUNCATE TABLE `' . $table . '`');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
