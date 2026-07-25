<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\HttpTestCase;

/**
 * A controller double used to prove the router can instantiate a
 * [class, method] handler by itself.
 */
final class RouterTestController
{
    public function show(Request $request, string $id): Response
    {
        return Response::html('shown:' . $id);
    }

    public function plain(Request $request): string
    {
        return 'plain string';
    }
}

final class RouterTest extends HttpTestCase
{
    private function request(string $method, string $path): Request
    {
        return new Request($method, $path, [], [], []);
    }

    public function testDispatchesAClosureHandler(): void
    {
        $router = new Router();
        $router->get('/ping', static fn (Request $r): Response => Response::html('pong'));

        self::assertSame('pong', self::bodyOf($router->dispatch($this->request('GET', '/ping'))));
    }

    public function testInstantiatesAControllerClassHandler(): void
    {
        $router = new Router();
        $router->get('/things/{id}', [RouterTestController::class, 'show']);

        $response = $router->dispatch($this->request('GET', '/things/42'));

        self::assertSame('shown:42', self::bodyOf($response));
    }

    public function testAcceptsAnAlreadyInstantiatedControllerHandler(): void
    {
        $router = new Router();
        $router->get('/things/{id}', [new RouterTestController(), 'show']);

        self::assertSame('shown:7', self::bodyOf($router->dispatch($this->request('GET', '/things/7'))));
    }

    public function testWrapsNonResponseReturnValuesInAnHtmlResponse(): void
    {
        $router = new Router();
        $router->get('/plain', [RouterTestController::class, 'plain']);

        $response = $router->dispatch($this->request('GET', '/plain'));

        self::assertSame('plain string', self::bodyOf($response));
        self::assertSame(200, self::statusOf($response));
    }

    #[DataProvider('verbProvider')]
    public function testEachVerbHelperRegistersItsOwnMethod(string $verb): void
    {
        $router = new Router();
        $router->{strtolower($verb)}('/resource', static fn (): Response => Response::html($verb));

        self::assertSame($verb, self::bodyOf($router->dispatch($this->request($verb, '/resource'))));
    }

    /** @return array<string, array{string}> */
    public static function verbProvider(): array
    {
        return ['GET' => ['GET'], 'POST' => ['POST'], 'PUT' => ['PUT'], 'DELETE' => ['DELETE']];
    }

    public function testAddUppercasesTheMethodName(): void
    {
        $router = new Router();
        $router->add('patch', '/resource', static fn (): Response => Response::html('patched'));

        self::assertSame('patched', self::bodyOf($router->dispatch($this->request('PATCH', '/resource'))));
    }

    public function testUnknownPathThrowsNotFound(): void
    {
        $router = new Router();
        $router->get('/known', static fn (): Response => Response::html('ok'));

        $this->expectException(HttpException::class);

        try {
            $router->dispatch($this->request('GET', '/unknown'));
        } catch (HttpException $e) {
            self::assertSame(404, $e->getStatusCode());
            throw $e;
        }
    }

    public function testKnownPathWithTheWrongMethodThrowsNotFound(): void
    {
        $router = new Router();
        $router->get('/only-get', static fn (): Response => Response::html('ok'));

        $this->expectException(HttpException::class);
        $router->dispatch($this->request('POST', '/only-get'));
    }

    public function testRoutePatternsAreAnchoredAtBothEnds(): void
    {
        $router = new Router();
        $router->get('/admin', static fn (): Response => Response::html('admin'));

        $this->expectException(HttpException::class);
        $router->dispatch($this->request('GET', '/admin/users'));
    }

    public function testPlaceholdersDoNotMatchAcrossSlashes(): void
    {
        $router = new Router();
        $router->get('/livrets/{id}', static fn (Request $r, string $id): Response => Response::html($id));

        $this->expectException(HttpException::class);
        $router->dispatch($this->request('GET', '/livrets/1/s2'));
    }

    public function testMultiplePlaceholdersArePassedInOrder(): void
    {
        $router = new Router();
        $router->get(
            '/livrets/{id}/{key}',
            static fn (Request $r, string $id, string $key): Response => Response::html($id . '|' . $key),
        );

        self::assertSame('9|s3a', self::bodyOf($router->dispatch($this->request('GET', '/livrets/9/s3a'))));
    }

    public function testTheFirstMatchingRouteWins(): void
    {
        $router = new Router();
        $router->get('/x', static fn (): Response => Response::html('first'));
        $router->get('/x', static fn (): Response => Response::html('second'));

        self::assertSame('first', self::bodyOf($router->dispatch($this->request('GET', '/x'))));
    }

    public function testMiddlewareRunsInRegistrationOrderAroundTheHandler(): void
    {
        $trace = [];

        $outer = static function (Request $request, callable $next) use (&$trace): Response {
            $trace[] = 'outer:before';
            $response = $next($request);
            $trace[] = 'outer:after';
            return $response;
        };
        $inner = static function (Request $request, callable $next) use (&$trace): Response {
            $trace[] = 'inner:before';
            $response = $next($request);
            $trace[] = 'inner:after';
            return $response;
        };

        $router = new Router();
        $router->get('/guarded', static function () use (&$trace): Response {
            $trace[] = 'handler';
            return Response::html('ok');
        }, [$outer, $inner]);

        $router->dispatch($this->request('GET', '/guarded'));

        self::assertSame(
            ['outer:before', 'inner:before', 'handler', 'inner:after', 'outer:after'],
            $trace,
        );
    }

    public function testMiddlewareCanShortCircuitTheHandler(): void
    {
        $reached = false;

        $router = new Router();
        $router->get('/guarded', static function () use (&$reached): Response {
            $reached = true;
            return Response::html('handler');
        }, [static fn (Request $r, callable $next): Response => Response::redirect('/login')]);

        $response = $router->dispatch($this->request('GET', '/guarded'));

        self::assertFalse($reached, 'The handler must not run when middleware short-circuits.');
        self::assertSame('/login', self::locationOf($response));
    }
}
