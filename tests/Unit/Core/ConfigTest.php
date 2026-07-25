<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Config;
use Tests\Support\TestCase;

final class ConfigTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $originalItems = [];

    protected function setUp(): void
    {
        parent::setUp();

        /** @var array<string, mixed> $items */
        $items = self::getStatic(Config::class, 'items');
        $this->originalItems = $items;
    }

    protected function tearDown(): void
    {
        self::setStatic(Config::class, 'items', $this->originalItems);
        self::setStatic(Config::class, 'booted', true);

        parent::tearDown();
    }

    public function testGetReadsDotNotation(): void
    {
        self::assertSame('testing', Config::get('app.env'));
        self::assertSame(3306, Config::get('db.port'));
        self::assertSame('utf8mb4', Config::get('db.charset'));
    }

    public function testGetReturnsWholeSections(): void
    {
        $db = Config::get('db');

        self::assertIsArray($db);
        self::assertArrayHasKey('host', $db);
    }

    public function testGetFallsBackToTheDefaultForMissingKeys(): void
    {
        self::assertNull(Config::get('nope.nothing'));
        self::assertSame('fallback', Config::get('nope.nothing', 'fallback'));
        self::assertSame('fallback', Config::get('db.port.deeper', 'fallback'));
    }

    public function testIsDebugAndIsProductionReflectTheEnvironment(): void
    {
        self::assertFalse(Config::isDebug());
        self::assertFalse(Config::isProduction());

        self::setStatic(Config::class, 'items', [
            'app' => ['debug' => true, 'env' => 'production', 'url' => 'https://x.test'],
        ]);

        self::assertTrue(Config::isDebug());
        self::assertTrue(Config::isProduction());
    }

    public function testUrlBuildsAppRelativeUrls(): void
    {
        self::assertSame('http://localhost/livret/public', Config::url());
        self::assertSame('http://localhost/livret/public/login', Config::url('login'));
        self::assertSame('http://localhost/livret/public/login', Config::url('/login'));
    }

    public function testUrlWithoutAConfiguredBaseReturnsARelativePath(): void
    {
        self::setStatic(Config::class, 'items', []);

        self::assertSame('', Config::url());
        self::assertSame('/login', Config::url('/login'));
    }

    public function testBootIsIdempotent(): void
    {
        $before = Config::get('app.name');

        Config::boot('/definitely/not/a/real/path');

        self::assertSame($before, Config::get('app.name'), 'A second boot must not re-read anything.');
    }

    public function testBootLoadsDotEnvAndConfigFromTheGivenBasePath(): void
    {
        $base = sys_get_temp_dir() . '/livret-config-boot-' . bin2hex(random_bytes(6));
        mkdir($base . '/config', 0o777, true);

        file_put_contents($base . '/.env', "LIVRET_TEST_ONLY_KEY=from-dotenv\n");
        file_put_contents(
            $base . '/config/config.php',
            '<?php return ["probe" => ["value" => env("LIVRET_TEST_ONLY_KEY", "missing")]];',
        );

        self::setStatic(Config::class, 'booted', false);
        self::setStatic(Config::class, 'items', []);

        try {
            Config::boot($base);

            self::assertSame('from-dotenv', Config::get('probe.value'));
        } finally {
            unset($_ENV['LIVRET_TEST_ONLY_KEY'], $_SERVER['LIVRET_TEST_ONLY_KEY']);
            unlink($base . '/.env');
            unlink($base . '/config/config.php');
            rmdir($base . '/config');
            rmdir($base);
        }
    }
}
