<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Auth;
use App\Repositories\CatalogRepository;
use PHPUnit\Framework\TestCase as BaseTestCase;
use ReflectionClass;

/**
 * Base test case: a clean database, a clean session and clean superglobals for
 * every test, plus resets for the request-scoped static caches the application
 * keeps (Auth's resolved user, CatalogRepository's catalogs).
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TestDb::truncate();
        $this->resetStatics();
        $this->startCleanSession();

        $_GET  = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI']    = '/';
        $_SERVER['SCRIPT_NAME']    = '/index.php';
        $_SERVER['REMOTE_ADDR']    = '127.0.0.1';
        unset($_SERVER['HTTP_REFERER']);
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }

        $this->resetStatics();

        parent::tearDown();
    }

    /** Start (or restart) an empty session so each test gets isolated state. */
    protected function startCleanSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        session_start();
        $_SESSION = [];
    }

    /** Drop the session entirely — for tests that exercise Session::start(). */
    protected function closeSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
    }

    /** Forget the request-scoped caches so the next call re-reads the database. */
    protected function resetStatics(): void
    {
        self::setStatic(Auth::class, 'cached', null);
        self::setStatic(Auth::class, 'resolved', false);

        foreach (['competencies', 'behaviorCriteria', 'batModules'] as $property) {
            self::setStatic(CatalogRepository::class, $property, null);
        }
    }

    /**
     * @param class-string $class
     */
    protected static function setStatic(string $class, string $property, mixed $value): void
    {
        $reflection = new ReflectionClass($class);
        $reflection->getProperty($property)->setValue(null, $value);
    }

    /**
     * @param class-string $class
     */
    protected static function getStatic(string $class, string $property): mixed
    {
        $reflection = new ReflectionClass($class);
        return $reflection->getProperty($property)->getValue();
    }

    /** Log the given user in the way the application does. */
    protected function actingAs(int $userId): void
    {
        Auth::establish($userId);
    }

    /** Put a valid CSRF token in the session and return it. */
    protected function csrfToken(): string
    {
        return \App\Core\Csrf::token();
    }
}
