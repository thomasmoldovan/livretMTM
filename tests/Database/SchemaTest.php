<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Core\Db;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\TestCase;
use Tests\Support\TestDb;

/**
 * The schema is a security control in its own right: enums bound the values a
 * column can hold, unique keys enforce the 1:1 apprentice ↔ livret rule, and
 * foreign keys stop orphaned or cross-tenant rows.
 */
final class SchemaTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function expectedTableProvider(): array
    {
        $tables = [
            'users', 'password_resets', 'promotions', 'livrets',
            'ref_competencies', 'ref_behavior_criteria', 'ref_bat_modules',
            'livret_behavior_ratings', 'livret_behavior_moments',
            'livret_competency_log', 'livret_ccp_eval', 'livret_dossier',
            'livret_company_activities', 'livret_company_blocks',
            'livret_transversal', 'livret_transversal_meta',
            'livret_final_eval', 'livret_final_comments',
            'livret_review_meetings',
            'migrations',
        ];

        return array_combine($tables, array_map(static fn (string $t): array => [$t], $tables));
    }

    #[DataProvider('expectedTableProvider')]
    public function testTheMigrationsCreatedEveryTable(string $table): void
    {
        self::assertContains($table, TestDb::tables());
    }

    public function testEveryMigrationFileWasRecordedAsApplied(): void
    {
        $files = array_map('basename', glob(base_path('database/migrations/*.sql')) ?: []);
        $applied = Db::connection()->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);

        self::assertNotEmpty($files);
        self::assertEqualsCanonicalizing($files, $applied);
    }

    public function testEveryTableUsesInnodbAndUtf8mb4(): void
    {
        $rows = Db::fetchAll(
            'SELECT table_name, engine, table_collation
             FROM information_schema.tables WHERE table_schema = DATABASE()',
        );

        foreach ($rows as $row) {
            $name = $row['table_name'] ?? $row['TABLE_NAME'];
            $engine = $row['engine'] ?? $row['ENGINE'];
            $collation = $row['table_collation'] ?? $row['TABLE_COLLATION'];

            self::assertSame('InnoDB', $engine, $name . ' must be transactional.');
            self::assertStringStartsWith('utf8mb4', (string) $collation, $name);
        }
    }

    public function testEmailsAreUnique(): void
    {
        Factory::user('tutor', ['email' => 'unique@example.test']);

        $this->expectException(PDOException::class);

        Factory::user('trainer', ['email' => 'unique@example.test']);
    }

    public function testAnApprenticeCanOnlyEverHaveOneLivret(): void
    {
        $livret = Factory::livret();

        $this->expectException(PDOException::class);

        Factory::livret(['apprentice_id' => $livret['apprentice_id']]);
    }

    public function testTheRoleColumnRejectsAnythingOutsideTheEnum(): void
    {
        $this->expectException(PDOException::class);

        Db::execute(
            'INSERT INTO users (email, first_name, last_name, role, is_active) VALUES (?, ?, ?, ?, 1)',
            ['enum@example.test', 'A', 'B', 'superadmin'],
        );
    }

    public function testTheLivretStatusColumnRejectsAnythingOutsideTheEnum(): void
    {
        $livret = Factory::livret();

        $this->expectException(PDOException::class);

        Db::execute('UPDATE livrets SET status = ? WHERE id = ?', ['deleted', $livret['id']]);
    }

    public function testALivretCannotReferenceAMissingUser(): void
    {
        $this->expectException(PDOException::class);

        Db::execute(
            'INSERT INTO livrets (promotion_id, apprentice_user_id, tutor_user_id, trainer_user_id)
             VALUES (?, ?, ?, ?)',
            [Factory::promotion(), 999999, 999999, 999999],
        );
    }

    public function testSectionContentCannotReferenceAMissingLivret(): void
    {
        $this->expectException(PDOException::class);

        Db::execute(
            'INSERT INTO livret_review_meetings (livret_id, moment) VALUES (?, ?)',
            [999999, 'debut'],
        );
    }

    public function testDeletingALivretCascadesToItsContent(): void
    {
        $livret = Factory::livret();

        Db::execute(
            'INSERT INTO livret_review_meetings (livret_id, moment, assessment_text) VALUES (?, ?, ?)',
            [$livret['id'], 'debut', 'Bilan'],
        );

        Db::execute('DELETE FROM livrets WHERE id = ?', [$livret['id']]);

        self::assertSame(
            0,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_review_meetings WHERE livret_id = ?', [$livret['id']]),
        );
    }

    public function testAUserWhoOwnsALivretCannotSimplyBeDeleted(): void
    {
        $livret = Factory::livret();

        $this->expectException(PDOException::class);

        Db::execute('DELETE FROM users WHERE id = ?', [$livret['apprentice_id']]);
    }

    public function testThePasswordHashColumnIsWideEnoughForFutureAlgorithms(): void
    {
        $length = Db::scalar(
            "SELECT character_maximum_length FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'password_hash'",
        );

        self::assertGreaterThanOrEqual(255, (int) $length);
    }

    public function testThePasswordResetTableStoresHashedTokensOnly(): void
    {
        $columns = Db::fetchAll(
            "SELECT column_name FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'password_resets'",
        );

        $names = array_map(
            static fn (array $c): string => strtolower((string) ($c['column_name'] ?? $c['COLUMN_NAME'])),
            $columns,
        );

        self::assertContains('token_hash', $names);
        self::assertNotContains('token', $names, 'A reset token must never be stored in the clear.');
        self::assertContains('expires_at', $names);
        self::assertContains('used_at', $names);
    }

    public function testTheReferenceCatalogsAreSeededExactlyOnce(): void
    {
        self::assertSame(10, (int) Db::scalar('SELECT COUNT(*) FROM ref_competencies'));
        self::assertSame(5, (int) Db::scalar('SELECT COUNT(*) FROM ref_bat_modules'));
        self::assertGreaterThan(0, (int) Db::scalar('SELECT COUNT(*) FROM ref_behavior_criteria'));

        self::assertSame(
            10,
            (int) Db::scalar('SELECT COUNT(DISTINCT module_no) FROM ref_competencies'),
            'Re-running the seeder must not duplicate rows.',
        );
    }

    public function testTheSeededAdminAccountIsHashedAndActive(): void
    {
        // The admin seed runs against a truncated table in each test, so it is
        // re-executed here through the same seeder the migration runner uses.
        $seed = require base_path('database/seeds/0001_first_admin.php');

        ob_start();
        $seed(Db::connection());
        $seed(Db::connection()); // idempotent
        ob_end_clean();

        $row = Db::fetch('SELECT * FROM users WHERE email = ?', ['seed-admin@example.test']);

        self::assertNotNull($row);
        self::assertSame('admin', $row['role']);
        self::assertSame(1, (int) $row['is_active']);
        self::assertNotSame('seed-password', $row['password_hash']);
        self::assertTrue(password_verify('seed-password', (string) $row['password_hash']));
        self::assertSame(1, (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['seed-admin@example.test']));
    }

    public function testTheCatalogSeederIsIdempotent(): void
    {
        $seed = require base_path('database/seeds/0002_reference_catalogs.php');

        ob_start();
        $seed(Db::connection());
        ob_end_clean();

        self::assertSame(10, (int) Db::scalar('SELECT COUNT(*) FROM ref_competencies'));
        self::assertSame(5, (int) Db::scalar('SELECT COUNT(*) FROM ref_bat_modules'));
    }
}
