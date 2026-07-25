<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Response;
use Tests\Support\HttpTestCase;

final class ResponseTest extends HttpTestCase
{
    public function testHtmlSetsBodyStatusAndContentType(): void
    {
        $response = Response::html('<p>hi</p>');

        self::assertSame('<p>hi</p>', self::bodyOf($response));
        self::assertSame(200, self::statusOf($response));
        self::assertSame(['Content-Type' => 'text/html; charset=UTF-8'], self::headersOf($response));
    }

    public function testHtmlAcceptsACustomStatus(): void
    {
        self::assertSame(404, self::statusOf(Response::html('nope', 404)));
    }

    public function testRedirectSetsLocationAndAnEmptyBody(): void
    {
        $response = Response::redirect('https://example.test/login');

        self::assertSame(302, self::statusOf($response));
        self::assertSame('', self::bodyOf($response));
        self::assertSame('https://example.test/login', self::locationOf($response));
    }

    public function testRedirectAcceptsACustomStatus(): void
    {
        self::assertSame(301, self::statusOf(Response::redirect('/x', 301)));
    }

    public function testWithHeaderAndWithStatusAreChainable(): void
    {
        $response = Response::html('body')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withStatus(418);

        self::assertSame(418, self::statusOf($response));
        self::assertSame('DENY', self::headersOf($response)['X-Frame-Options']);
    }

    public function testWithHeaderOverwritesAnExistingHeader(): void
    {
        $response = Response::html('body')->withHeader('Content-Type', 'application/json');

        self::assertSame('application/json', self::headersOf($response)['Content-Type']);
    }

    public function testSendEchoesTheBodyAndAppliesTheStatus(): void
    {
        ob_start();
        Response::html('<h1>sent</h1>', 201)->withHeader('X-Test', 'yes')->send();
        $output = (string) ob_get_clean();

        self::assertSame('<h1>sent</h1>', $output);
        self::assertSame(201, http_response_code());

        http_response_code(200);
    }

    public function testConstructorDefaultsToAnEmpty200WithNoHeaders(): void
    {
        $response = new Response();

        self::assertSame('', self::bodyOf($response));
        self::assertSame(200, self::statusOf($response));
        self::assertSame([], self::headersOf($response));
    }
}
