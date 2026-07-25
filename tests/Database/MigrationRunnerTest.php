<?php

declare(strict_types=1);

namespace Tests\Database;

use Tests\Support\TestCase;

/**
 * database/migrate.php is the deployment entry point. It runs in its own
 * process (it is a script, not a class), so it is driven here as a subprocess
 * against a throwaway schema.
 */
final class MigrationRunnerTest extends TestCase
{
    private string $schema = '';

    protected function tearDown(): void
    {
        if ($this->schema !== '') {
            \App\Core\Db::connection()->exec('DROP DATABASE IF EXISTS `' . $this->schema . '`');
            $this->schema = '';
        }

        parent::tearDown();
    }

    /**
     * @return array{status: int, output: string}
     */
    private function runMigrate(string ...$arguments): array
    {
        $env = [
            'DB_HOST'     => (string) config('db.host'),
            'DB_PORT'     => (string) config('db.port'),
            'DB_NAME'     => $this->schema,
            'DB_USER'     => (string) config('db.user'),
            'DB_PASSWORD' => (string) config('db.password'),
            'APP_ENV'     => 'testing',
            'SEED_ADMIN_EMAIL'    => 'runner-admin@example.test',
            'SEED_ADMIN_PASSWORD' => 'runner-password',
        ];

        $prefix = '';
        foreach ($env as $key => $value) {
            $prefix .= $key . '=' . escapeshellarg($value) . ' ';
        }

        $command = $prefix . escapeshellarg(PHP_BINARY) . ' '
            . escapeshellarg(base_path('database/migrate.php'));

        foreach ($arguments as $argument) {
            $command .= ' ' . escapeshellarg($argument);
        }

        exec($command . ' 2>&1', $output, $status);

        return ['status' => $status, 'output' => implode("\n", $output)];
    }

    private function newSchema(): void
    {
        $this->schema = 'livret_migrate_probe_' . bin2hex(random_bytes(4));
    }

    public function testItCreatesTheSchemaAppliesMigrationsAndSeeds(): void
    {
        $this->newSchema();

        $result = $this->runMigrate('--fresh');

        self::assertSame(0, $result['status'], $result['output']);
        self::assertStringContainsString('database `' . $this->schema . '` ready', $result['output']);
        self::assertStringContainsString('migration(s) applied', $result['output']);
        self::assertStringContainsString('seeding complete', $result['output']);
        self::assertStringContainsString('migrate finished', $result['output']);

        $tables = $this->tablesIn($this->schema);

        self::assertContains('users', $tables);
        self::assertContains('livrets', $tables);
        self::assertContains('migrations', $tables);
    }

    public function testASecondRunAppliesNothing(): void
    {
        $this->newSchema();

        $this->runMigrate('--fresh');
        $result = $this->runMigrate();

        self::assertSame(0, $result['status'], $result['output']);
        self::assertStringContainsString('no pending migrations', $result['output']);
    }

    public function testSeedingIsIdempotentAcrossRuns(): void
    {
        $this->newSchema();

        $this->runMigrate('--fresh');
        $second = $this->runMigrate('--seed');

        self::assertStringContainsString('admin already present', $second['output']);

        $count = \App\Core\Db::scalar(
            'SELECT COUNT(*) FROM `' . $this->schema . '`.users WHERE email = ?',
            ['runner-admin@example.test'],
        );

        self::assertSame(1, (int) $count);
    }

    public function testFreshDropsEverythingFirst(): void
    {
        $this->newSchema();

        $this->runMigrate('--fresh');

        \App\Core\Db::connection()->exec(
            'CREATE TABLE `' . $this->schema . '`.stray (id INT PRIMARY KEY) ENGINE=InnoDB',
        );
        self::assertContains('stray', $this->tablesIn($this->schema));

        $result = $this->runMigrate('--fresh');

        self::assertStringContainsString('dropped all tables', $result['output']);
        self::assertNotContains('stray', $this->tablesIn($this->schema));
    }

    public function testTheRunnerRefusesToServeOverHttp(): void
    {
        $source = (string) file_get_contents(base_path('database/migrate.php'));

        self::assertStringContainsString("PHP_SAPI !== 'cli'", $source);
        self::assertStringContainsString('http_response_code(403)', $source);
    }

    /** @return list<string> */
    private function tablesIn(string $schema): array
    {
        $rows = \App\Core\Db::fetchAll(
            'SELECT table_name FROM information_schema.tables WHERE table_schema = ?',
            [$schema],
        );

        return array_map(
            static fn (array $row): string => (string) ($row['table_name'] ?? $row['TABLE_NAME']),
            $rows,
        );
    }
}
