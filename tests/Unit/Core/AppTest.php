<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Config;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class AppTest extends HttpTestCase
{
    protected function tearDown(): void
    {
        http_response_code(200);
        parent::tearDown();
    }

    public function testRunDispatchesAKnownRouteAndSendsTheResponse(): void
    {
        $result = $this->runKernel('GET', '/login');

        self::assertSame(200, $result['status']);
        self::assertStringContainsString('Connexion', $result['body']);
    }

    public function testRunRendersABranded404ForAnUnknownRoute(): void
    {
        $result = $this->runKernel('GET', '/no/such/page');

        self::assertSame(404, $result['status']);
        self::assertStringContainsString('Page introuvable', $result['body']);
        self::assertStringContainsString('404', $result['body']);
    }

    public function testRunRendersABranded403WhenAGuardRejectsTheRequest(): void
    {
        $this->actingAs(Factory::user('apprentice'));

        $result = $this->runKernel('GET', '/admin/users');

        self::assertSame(403, $result['status']);
        self::assertStringContainsString('Accès refusé', $result['body']);
    }

    public function testAnUnexpectedThrowableBecomesAGeneric500WhenDebugIsOff(): void
    {
        // A session-carried identity forces the guard to hit the database.
        $_SESSION['auth_user_id'] = 1;

        $result = $this->withBrokenDatabase(fn (): array => $this->runKernel('GET', '/dashboard'));

        self::assertSame(500, $result['status']);
        self::assertStringContainsString('Erreur serveur', $result['body']);
        self::assertStringNotContainsString('Stack trace', $result['body']);
        self::assertStringNotContainsString('PDOException', $result['body']);
    }

    public function testDebugModeShowsTheStackTrace(): void
    {
        /** @var array<string, mixed> $items */
        $items = self::getStatic(Config::class, 'items');
        $debug = $items;
        $debug['app']['debug'] = true;
        self::setStatic(Config::class, 'items', $debug);
        $_SESSION['auth_user_id'] = 1;

        try {
            $result = $this->withBrokenDatabase(fn (): array => $this->runKernel('GET', '/dashboard'));

            self::assertSame(500, $result['status']);
            self::assertStringContainsString('Stack trace', $result['body']);
        } finally {
            self::setStatic(Config::class, 'items', $items);
        }
    }

    public function testTheErrorPageFallsBackToPlainHtmlWhenTheErrorViewIsMissing(): void
    {
        $view   = base_path('views/errors/generic.php');
        $backup = $view . '.bak';

        rename($view, $backup);

        try {
            $result = $this->runKernel('GET', '/no/such/page');

            self::assertSame(404, $result['status']);
            self::assertStringContainsString('<h1>404', $result['body']);
            self::assertStringContainsString('Page introuvable', $result['body']);
        } finally {
            rename($backup, $view);
        }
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
        $pdo   = self::getStatic(\App\Core\Db::class, 'pdo');

        $broken = $items;
        $broken['db']['name'] = 'schema_that_does_not_exist';

        self::setStatic(Config::class, 'items', $broken);
        self::setStatic(\App\Core\Db::class, 'pdo', null);

        try {
            return $callback();
        } finally {
            self::setStatic(Config::class, 'items', $items);
            self::setStatic(\App\Core\Db::class, 'pdo', $pdo);
        }
    }
}
