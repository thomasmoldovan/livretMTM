<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Array-table router with {param} placeholders and a middleware pipeline.
 *
 * Handlers may be a closure or a [ControllerClass::class, 'method'] pair.
 * Middleware are callables: fn(Request $request, callable $next): Response.
 * (No middleware is registered in Phase 0 — the pipeline is ready for auth
 * and role guards in later phases.)
 */
final class Router
{
    /** @var array<string, array<int, array{regex:string, handler:callable|array, middleware:array<int,callable>}>> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->routes[strtoupper($method)][] = [
            'regex'      => $this->compile($pattern),
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function get(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middleware);
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes[$request->method] ?? [] as $route) {
            if (preg_match($route['regex'], $request->path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return $this->runPipeline($route, $request, $params);
            }
        }

        throw HttpException::notFound();
    }

    private function compile(string $pattern): string
    {
        $regex = preg_replace_callback(
            '#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#',
            static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $pattern,
        );

        return '#^' . $regex . '$#';
    }

    /**
     * @param array{regex:string, handler:callable|array, middleware:array<int,callable>} $route
     * @param array<string, string> $params
     */
    private function runPipeline(array $route, Request $request, array $params): Response
    {
        $core = fn (Request $req): Response => $this->invoke($route['handler'], $req, $params);

        $chain = array_reduce(
            array_reverse($route['middleware']),
            static fn (callable $next, callable $middleware): callable
                => static fn (Request $req): Response => $middleware($req, $next),
            $core,
        );

        return $chain($request);
    }

    /**
     * @param array<string, string> $params
     */
    private function invoke(callable|array $handler, Request $request, array $params): Response
    {
        if (is_array($handler) && is_string($handler[0] ?? null)) {
            [$class, $method] = $handler;
            $handler = [new $class(), $method];
        }

        /** @var callable $handler */
        $result = $handler($request, ...array_values($params));

        return $result instanceof Response ? $result : Response::html((string) $result);
    }
}
