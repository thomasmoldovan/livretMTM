<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use ReflectionObject;

/**
 * Drives real requests through the real route table, so controllers are always
 * exercised behind the middleware they are actually registered with.
 */
abstract class HttpTestCase extends TestCase
{
    /** Build the application router from config/routes.php. */
    protected function router(): Router
    {
        $router = new Router();

        /** @var callable(Router):void $register */
        $register = require base_path('config/routes.php');
        $register($router);

        return $router;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $query
     * @param array<string, mixed> $server
     */
    protected function makeRequest(
        string $method,
        string $path,
        array $post = [],
        array $query = [],
        array $server = [],
    ): Request {
        return new Request(
            strtoupper($method),
            $path,
            $query,
            $post,
            $server + ['REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'],
        );
    }

    /**
     * Dispatch through the router. HttpExceptions propagate so tests can assert
     * on the status code the kernel would render.
     *
     * @param array<string, mixed> $post
     * @param array<string, mixed> $query
     * @param array<string, mixed> $server
     */
    protected function call(
        string $method,
        string $path,
        array $post = [],
        array $query = [],
        array $server = [],
    ): Response {
        return $this->router()->dispatch($this->makeRequest($method, $path, $post, $query, $server));
    }

    /**
     * Dispatch a state-changing request with a valid CSRF token attached.
     *
     * @param array<string, mixed> $post
     */
    protected function post(string $path, array $post = []): Response
    {
        return $this->call('POST', $path, $post + ['_token' => $this->csrfToken()]);
    }

    /**
     * Run the request and return the HTTP status the kernel would emit,
     * turning an HttpException into its status code.
     *
     * @param array<string, mixed> $post
     */
    protected function statusFor(string $method, string $path, array $post = []): int
    {
        try {
            return self::statusOf($this->call($method, $path, $post));
        } catch (HttpException $e) {
            return $e->getStatusCode();
        }
    }

    /**
     * Boot the whole kernel (App::run) against the superglobals and capture
     * what it would have written to the client.
     *
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @return array{status: int, body: string}
     */
    protected function runKernel(string $method, string $uri, array $post = [], array $server = []): array
    {
        $_SERVER = $server + [
            'REQUEST_METHOD' => strtoupper($method),
            'REQUEST_URI'    => $uri,
            'SCRIPT_NAME'    => '/index.php',
            'REMOTE_ADDR'    => '127.0.0.1',
        ];
        $_POST = $post;
        $_GET  = [];

        ob_start();
        App::run();
        $body = (string) ob_get_clean();

        return ['status' => (int) http_response_code(), 'body' => $body];
    }

    // -----------------------------------------------------------------------
    // Response accessors (Response keeps its state private on purpose).
    // -----------------------------------------------------------------------

    protected static function statusOf(Response $response): int
    {
        return (int) self::readResponse($response, 'status');
    }

    protected static function bodyOf(Response $response): string
    {
        return (string) self::readResponse($response, 'body');
    }

    /** @return array<string, string> */
    protected static function headersOf(Response $response): array
    {
        /** @var array<string, string> $headers */
        $headers = self::readResponse($response, 'headers');
        return $headers;
    }

    protected static function locationOf(Response $response): ?string
    {
        return self::headersOf($response)['Location'] ?? null;
    }

    private static function readResponse(Response $response, string $property): mixed
    {
        return (new ReflectionObject($response))->getProperty($property)->getValue($response);
    }

    // -----------------------------------------------------------------------
    // Assertions
    // -----------------------------------------------------------------------

    protected function assertRedirect(Response $response, string $expectedPath): void
    {
        self::assertSame(302, self::statusOf($response), 'Expected a redirect response.');
        self::assertSame(url($expectedPath), self::locationOf($response));
    }

    protected function assertOk(Response $response): void
    {
        self::assertSame(200, self::statusOf($response));
    }

    /**
     * Assert the request is rejected with the given HTTP status.
     *
     * @param array<string, mixed> $post
     */
    protected function assertStatus(int $expected, string $method, string $path, array $post = []): void
    {
        self::assertSame($expected, $this->statusFor($method, $path, $post), "{$method} {$path}");
    }
}
