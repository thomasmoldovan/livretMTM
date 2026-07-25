<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\HttpException;
use RuntimeException;
use Tests\Support\TestCase;

final class HttpExceptionTest extends TestCase
{
    public function testDefaultsToAServerError(): void
    {
        $e = new HttpException();

        self::assertSame(500, $e->getStatusCode());
        self::assertSame('', $e->getMessage());
        self::assertInstanceOf(RuntimeException::class, $e);
    }

    public function testCarriesAStatusMessageAndPrevious(): void
    {
        $previous = new RuntimeException('root cause');
        $e = new HttpException(418, 'I am a teapot', $previous);

        self::assertSame(418, $e->getStatusCode());
        self::assertSame('I am a teapot', $e->getMessage());
        self::assertSame($previous, $e->getPrevious());
    }

    public function testNotFoundFactory(): void
    {
        self::assertSame(404, HttpException::notFound()->getStatusCode());
        self::assertSame('Page introuvable.', HttpException::notFound()->getMessage());
        self::assertSame('Custom', HttpException::notFound('Custom')->getMessage());
    }

    public function testForbiddenFactory(): void
    {
        self::assertSame(403, HttpException::forbidden()->getStatusCode());
        self::assertSame('Accès refusé.', HttpException::forbidden()->getMessage());
        self::assertSame('Nope', HttpException::forbidden('Nope')->getMessage());
    }

    public function testPageExpiredFactoryUses403NotTheUnofficial419(): void
    {
        $e = HttpException::pageExpired();

        self::assertSame(403, $e->getStatusCode());
        self::assertStringContainsString('Jeton de sécurité', $e->getMessage());
        self::assertSame('Custom', HttpException::pageExpired('Custom')->getMessage());
    }
}
