<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestCase;

final class RequestTest extends TestCase
{
    public function testCaptureReadsMethodPathAndSuperglobals(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'get';
        $_SERVER['REQUEST_URI']    = '/dashboard?page=2';
        $_SERVER['SCRIPT_NAME']    = '/index.php';
        $_GET  = ['page' => '2'];
        $_POST = [];

        $request = Request::capture();

        self::assertSame('GET', $request->method);
        self::assertSame('/dashboard', $request->path);
        self::assertSame(['page' => '2'], $request->query);
        self::assertSame([], $request->post);
    }

    public function testCaptureDefaultsToGetWhenMethodIsAbsent(): void
    {
        unset($_SERVER['REQUEST_METHOD']);
        $_SERVER['REQUEST_URI'] = '/';

        self::assertSame('GET', Request::capture()->method);
    }

    #[DataProvider('methodOverrideProvider')]
    public function testPostCanSpoofWriteMethods(string $override, string $expected): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI']    = '/admin/users/1/edit';
        $_POST = ['_method' => $override];

        self::assertSame($expected, Request::capture()->method);
    }

    /** @return array<string, array{string, string}> */
    public static function methodOverrideProvider(): array
    {
        return [
            'put'              => ['PUT', 'PUT'],
            'patch'            => ['patch', 'PATCH'],
            'delete'           => ['DELETE', 'DELETE'],
            'get is rejected'  => ['GET', 'POST'],
            'junk is rejected' => ['DROP TABLE users', 'POST'],
        ];
    }

    #[DataProvider('pathProvider')]
    public function testResolvePathStripsTheSubfolderAndTrailingSlashes(
        string $uri,
        string $scriptName,
        string $expected,
    ): void {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI']    = $uri;
        $_SERVER['SCRIPT_NAME']    = $scriptName;

        self::assertSame($expected, Request::capture()->path);
    }

    /** @return array<string, array{string, string, string}> */
    public static function pathProvider(): array
    {
        return [
            'root'                 => ['/', '/index.php', '/'],
            'plain path'           => ['/login', '/index.php', '/login'],
            'trailing slash'       => ['/login/', '/index.php', '/login'],
            'query string ignored' => ['/login?next=/admin', '/index.php', '/login'],
            'subfolder stripped'   => ['/libre/public/dashboard', '/libre/public/index.php', '/dashboard'],
            'subfolder root'       => ['/libre/public/', '/libre/public/index.php', '/'],
            'missing uri'          => ['', '/index.php', '/'],
        ];
    }

    public function testResolvePathFallsBackToRootWhenUriIsUnparseable(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI']    = 'http://:80';
        $_SERVER['SCRIPT_NAME']    = '/index.php';

        self::assertSame('/', Request::capture()->path);
    }

    public function testInputPrefersPostOverQueryAndFallsBackToTheDefault(): void
    {
        $request = new Request('POST', '/x', ['a' => 'from-query', 'b' => 'query-only'], ['a' => 'from-post'], []);

        self::assertSame('from-post', $request->input('a'));
        self::assertSame('query-only', $request->input('b'));
        self::assertNull($request->input('missing'));
        self::assertSame('fallback', $request->input('missing', 'fallback'));
    }

    public function testIsPostAndIsWrite(): void
    {
        self::assertTrue((new Request('POST', '/', [], [], []))->isPost());
        self::assertFalse((new Request('GET', '/', [], [], []))->isPost());

        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            self::assertTrue((new Request($method, '/', [], [], []))->isWrite(), $method);
        }
        foreach (['GET', 'HEAD', 'OPTIONS'] as $method) {
            self::assertFalse((new Request($method, '/', [], [], []))->isWrite(), $method);
        }
    }

    public function testIpReadsRemoteAddr(): void
    {
        self::assertSame('10.1.2.3', (new Request('GET', '/', [], [], ['REMOTE_ADDR' => '10.1.2.3']))->ip());
        self::assertNull((new Request('GET', '/', [], [], []))->ip());
    }
}
