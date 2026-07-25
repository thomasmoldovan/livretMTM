<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use Tests\Support\HttpTestCase;

/** Exposes the protected conveniences of the base controller. */
final class ControllerProbe extends Controller
{
    /** @param array<string, mixed> $data */
    public function callView(string $template, array $data = [], int $status = 200, ?string $layout = 'layouts/app'): Response
    {
        return $this->view($template, $data, $status, $layout);
    }

    public function callRedirect(string $path): Response
    {
        return $this->redirect($path);
    }

    public function callBack(Request $request): Response
    {
        return $this->back($request);
    }
}

final class ControllerTest extends HttpTestCase
{
    private ControllerProbe $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new ControllerProbe();
    }

    public function testViewRendersInsideTheDefaultLayout(): void
    {
        $response = $this->controller->callView('errors/generic', [
            'title'   => 'Erreur',
            'status'  => 500,
            'message' => 'Boom',
        ], 500, 'layouts/auth');

        self::assertSame(500, self::statusOf($response));
        self::assertStringContainsString('Boom', self::bodyOf($response));
        self::assertSame('text/html; charset=UTF-8', self::headersOf($response)['Content-Type']);
    }

    public function testViewCanSkipTheLayout(): void
    {
        $body = self::bodyOf($this->controller->callView('errors/generic', [
            'title'   => 'Erreur',
            'status'  => 404,
            'message' => 'Nope',
        ], 404, null));

        self::assertStringNotContainsString('<!doctype html>', $body);
    }

    public function testRedirectIsSubfolderAware(): void
    {
        $response = $this->controller->callRedirect('/dashboard');

        self::assertSame(302, self::statusOf($response));
        self::assertSame('http://localhost/livret/public/dashboard', self::locationOf($response));
    }

    public function testBackUsesTheRefererWhenPresent(): void
    {
        $request = $this->makeRequest('POST', '/settings', [], [], [
            'HTTP_REFERER' => 'http://localhost/livret/public/settings',
        ]);

        self::assertSame(
            'http://localhost/livret/public/settings',
            self::locationOf($this->controller->callBack($request)),
        );
    }

    public function testBackFallsBackToTheApplicationRoot(): void
    {
        $request = $this->makeRequest('POST', '/settings');

        self::assertSame(url('/'), self::locationOf($this->controller->callBack($request)));
    }
}
