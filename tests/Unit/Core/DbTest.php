<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Config;
use App\Core\Db;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Tests\Support\Factory;
use Tests\Support\TestCase;

final class DbTest extends TestCase
{
    public function testConnectionIsCreatedOnceAndConfiguredStrictly(): void
    {
        $pdo = Db::connection();

        self::assertSame($pdo, Db::connection(), 'The connection must be reused.');
        self::assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
        self::assertFalse(
            (bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES),
            'Emulated prepares must stay off so parameters are never interpolated.',
        );
    }

    public function testTheConnectionIsBuiltLazilyFromTheConfiguredDsn(): void
    {
        $existing = self::getStatic(Db::class, 'pdo');
        self::setStatic(Db::class, 'pdo', null);

        try {
            $pdo = Db::connection();

            self::assertInstanceOf(PDO::class, $pdo);
            self::assertSame(
                config('db.name'),
                $pdo->query('SELECT DATABASE()')->fetchColumn(),
                'The connection must open the configured schema.',
            );
            self::assertSame('utf8mb4', $pdo->query("SELECT @@character_set_client")->fetchColumn());
        } finally {
            self::setStatic(Db::class, 'pdo', $existing);
        }
    }

    public function testRunReturnsAnExecutedStatement(): void
    {
        $statement = Db::run('SELECT ? AS answer', [42]);

        self::assertInstanceOf(PDOStatement::class, $statement);
        self::assertSame(['answer' => '42'], $statement->fetch());
    }

    public function testFetchReturnsARowOrNull(): void
    {
        $id = Factory::user('admin', ['email' => 'db@example.test']);

        $row = Db::fetch('SELECT id, email FROM users WHERE id = ?', [$id]);

        self::assertNotNull($row);
        self::assertSame('db@example.test', $row['email']);
        self::assertNull(Db::fetch('SELECT id FROM users WHERE id = ?', [999999]));
    }

    public function testFetchAllReturnsEveryRowOrAnEmptyArray(): void
    {
        Factory::user('tutor');
        Factory::user('tutor');

        self::assertCount(2, Db::fetchAll('SELECT id FROM users WHERE role = ?', ['tutor']));
        self::assertSame([], Db::fetchAll('SELECT id FROM users WHERE role = ?', ['admin']));
    }

    public function testScalarReturnsTheFirstColumnOrNull(): void
    {
        Factory::user('trainer');

        self::assertSame(1, (int) Db::scalar('SELECT COUNT(*) FROM users'));
        self::assertNull(Db::scalar('SELECT email FROM users WHERE id = ?', [999999]));
    }

    public function testExecuteReturnsTheAffectedRowCount(): void
    {
        $id = Factory::user('apprentice');

        self::assertSame(1, Db::execute('UPDATE users SET first_name = ? WHERE id = ?', ['Renamed', $id]));
        self::assertSame(0, Db::execute('UPDATE users SET first_name = ? WHERE id = ?', ['Nobody', 999999]));
    }

    public function testLastInsertIdReflectsTheLatestInsert(): void
    {
        $id = Factory::user('apprentice');

        self::assertSame($id, Db::lastInsertId());
        self::assertGreaterThan(0, $id);
    }

    public function testPingReportsAHealthyConnection(): void
    {
        self::assertTrue(Db::ping());
    }

    public function testNamedParametersAreSupported(): void
    {
        $id = Factory::user('admin');

        $row = Db::fetch('SELECT id FROM users WHERE id = :id', ['id' => $id]);

        self::assertSame($id, (int) $row['id']);
    }

    public function testAFailedStatementSurfacesAsAPdoException(): void
    {
        $this->expectException(PDOException::class);

        Db::run('SELECT * FROM table_that_does_not_exist');
    }

    public function testConnectionFailureIsWrappedInARuntimeException(): void
    {
        $this->withBrokenDatabaseConfig(function (): void {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Database connection failed');

            Db::connection();
        });
    }

    public function testPingReturnsFalseWhenTheDatabaseIsUnreachable(): void
    {
        $this->withBrokenDatabaseConfig(function (): void {
            self::assertFalse(Db::ping());
        });
    }

    /**
     * Point the config at an unreachable server, run the assertion, and put
     * both the config and the shared connection back.
     */
    private function withBrokenDatabaseConfig(callable $assertions): void
    {
        /** @var array<string, mixed> $items */
        $items = self::getStatic(Config::class, 'items');
        $pdo   = self::getStatic(Db::class, 'pdo');

        $broken = $items;
        $broken['db']['host'] = '127.0.0.1';
        $broken['db']['port'] = 1;
        $broken['db']['name'] = 'no_such_database';

        self::setStatic(Config::class, 'items', $broken);
        self::setStatic(Db::class, 'pdo', null);

        try {
            $assertions();
        } finally {
            self::setStatic(Config::class, 'items', $items);
            self::setStatic(Db::class, 'pdo', $pdo);
        }
    }
}
