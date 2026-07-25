<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Config;
use App\Core\Db;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class InformationDisclosureTest extends HttpTestCase
{
    protected function tearDown(): void
    {
        http_response_code(200);
        parent::tearDown();
    }

    public function testProductionErrorsRevealNoInternals(): void
    {
        $_SESSION['auth_user_id'] = 1;

        $result = $this->withBrokenDatabase(fn (): array => $this->runKernel('GET', '/dashboard'));

        self::assertSame(500, $result['status']);

        foreach ([
            'Stack trace',
            'PDOException',
            'RuntimeException',
            '/src/Core/',
            'password',
            'vendor/',
            'SQLSTATE',
        ] as $leak) {
            self::assertStringNotContainsString($leak, $result['body'], 'Leaked: ' . $leak);
        }
    }

    public function testDebugIsOffByDefaultInTheShippedConfiguration(): void
    {
        $original = ['APP_DEBUG' => $_ENV['APP_DEBUG'], 'APP_ENV' => $_ENV['APP_ENV']];

        try {
            unset($_ENV['APP_DEBUG'], $_SERVER['APP_DEBUG'], $_ENV['APP_ENV'], $_SERVER['APP_ENV']);
            $config = require base_path('config/config.php');

            self::assertFalse($config['app']['debug'], 'APP_DEBUG must default to false.');
            self::assertSame('production', $config['app']['env'], 'APP_ENV must default to production.');
        } finally {
            foreach ($original as $key => $value) {
                $_ENV[$key] = $_SERVER[$key] = $value;
            }
        }
    }

    public function testA404DoesNotRevealWhetherARecordExists(): void
    {
        $this->actingAs(Factory::user('admin'));

        $existing = Factory::user('tutor', ['email' => 'exists@example.test']);

        // A missing id and a present-but-out-of-range id both render the same
        // branded page — no "record not found in table users" detail.
        $missing = $this->runKernel('GET', '/admin/users/999999/edit');

        self::assertSame(404, $missing['status']);
        self::assertStringContainsString('Page introuvable', $missing['body']);
        self::assertStringNotContainsString('SELECT', $missing['body']);
        self::assertStringNotContainsString('exists@example.test', $missing['body']);
        self::assertStringNotContainsString('id = ' . $existing, $missing['body']);
    }

    public function testTheDatabaseCredentialsNeverReachAPage(): void
    {
        $this->actingAs(Factory::user('admin'));

        $body = self::bodyOf($this->call('GET', '/dashboard'));

        self::assertStringNotContainsString((string) config('db.name'), $body);
        self::assertStringNotContainsString((string) config('db.user'), $body);
    }

    public function testTheCsrfTokenOfOneUserIsNotVisibleToAnother(): void
    {
        $first = \App\Core\Csrf::token();

        $this->startCleanSession();
        $this->resetStatics();
        $this->actingAs(Factory::user('admin'));

        $body = self::bodyOf($this->call('GET', '/admin/users/create'));

        self::assertStringNotContainsString($first, $body);
    }

    public function testTheLoginPageDoesNotEnumerateAccounts(): void
    {
        Factory::user('admin', ['email' => 'real@example.test']);

        $this->post('/login', ['email' => 'real@example.test', 'password' => 'wrong']);
        $realMessage = $_SESSION['_flash_new']['error'];

        $this->startCleanSession();
        $this->post('/login', ['email' => 'fake@example.test', 'password' => 'wrong']);

        self::assertSame($realMessage, $_SESSION['_flash_new']['error']);
        self::assertSame(__('auth.invalid'), $realMessage);
    }

    public function testTheApplicationSourceIsBlockedByTheWebServerRules(): void
    {
        $htaccess = (string) file_get_contents(base_path('.htaccess'));

        foreach (['src', 'config', 'database', 'lang', 'vendor', 'node_modules'] as $directory) {
            self::assertStringContainsString($directory, $htaccess, $directory . ' must be blocked.');
        }

        self::assertStringContainsString('Options -Indexes', $htaccess);
        self::assertMatchesRegularExpression('/FilesMatch.*env/', $htaccess);
        self::assertMatchesRegularExpression('/RewriteRule \(\^\|\/\)\\\\\./', $htaccess, 'Dotfiles must be blocked.');
    }

    public function testTheEnvExampleCarriesNoRealSecrets(): void
    {
        $example = (string) file_get_contents(base_path('.env.example'));

        self::assertMatchesRegularExpression('/^DB_PASSWORD=\s*$/m', $example);
        self::assertMatchesRegularExpression('/^MAIL_PASSWORD=\s*$/m', $example);
    }

    public function testTheEnvFileIsGitIgnored(): void
    {
        $gitignore = (string) file_get_contents(base_path('.gitignore'));

        self::assertMatchesRegularExpression('/^\.env$/m', $gitignore);
        self::assertMatchesRegularExpression('/^vendor\/$/m', $gitignore);
    }

    /**
     * @template T
     * @param callable():T $callback
     * @return T
     */
    private function withBrokenDatabase(callable $callback): mixed
    {
        /** @var array<string, mixed> $items */
        $items = self::getStatic(Config::class, 'items');
        $pdo   = self::getStatic(Db::class, 'pdo');

        $broken = $items;
        $broken['db']['name'] = 'schema_that_does_not_exist';

        self::setStatic(Config::class, 'items', $broken);
        self::setStatic(Db::class, 'pdo', null);

        try {
            return $callback();
        } finally {
            self::setStatic(Config::class, 'items', $items);
            self::setStatic(Db::class, 'pdo', $pdo);
        }
    }
}
