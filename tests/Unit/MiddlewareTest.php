<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\HttpException;
use App\Core\Response;
use App\Middleware\RequireAuth;
use App\Middleware\RequireRole;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class MiddlewareTest extends HttpTestCase
{
    public function testRequireAuthLetsAnAuthenticatedUserThrough(): void
    {
        $this->actingAs(Factory::user('apprentice'));

        $reached = false;
        $response = (new RequireAuth())(
            $this->makeRequest('GET', '/dashboard'),
            function () use (&$reached): Response {
                $reached = true;
                return Response::html('inner');
            },
        );

        self::assertTrue($reached);
        self::assertSame('inner', self::bodyOf($response));
    }

    public function testRequireAuthRedirectsGuestsToLoginWithAFlashMessage(): void
    {
        $reached = false;
        $response = (new RequireAuth())(
            $this->makeRequest('GET', '/dashboard'),
            function () use (&$reached): Response {
                $reached = true;
                return Response::html('inner');
            },
        );

        self::assertFalse($reached, 'Guests must never reach the handler.');
        self::assertSame(302, self::statusOf($response));
        self::assertSame(url('/login'), self::locationOf($response));
        self::assertSame(
            __('auth.please_login'),
            $_SESSION['_flash_new']['info'] ?? null,
        );
    }

    public function testRequireRoleLetsAMatchingRoleThrough(): void
    {
        $this->actingAs(Factory::user('admin'));

        $response = (new RequireRole(['admin']))(
            $this->makeRequest('GET', '/admin/users'),
            static fn (): Response => Response::html('inner'),
        );

        self::assertSame('inner', self::bodyOf($response));
    }

    public function testRequireRoleAcceptsAnyOfSeveralRoles(): void
    {
        $this->actingAs(Factory::user('trainer'));

        $response = (new RequireRole(['admin', 'trainer']))(
            $this->makeRequest('GET', '/x'),
            static fn (): Response => Response::html('inner'),
        );

        self::assertSame('inner', self::bodyOf($response));
    }

    public function testRequireRoleForbidsAMismatchedRole(): void
    {
        $this->actingAs(Factory::user('tutor'));

        $this->expectException(HttpException::class);

        try {
            (new RequireRole(['admin']))(
                $this->makeRequest('GET', '/admin/users'),
                static fn (): Response => Response::html('inner'),
            );
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
            throw $e;
        }
    }

    public function testRequireRoleForbidsGuests(): void
    {
        $this->expectException(HttpException::class);

        (new RequireRole(['admin']))(
            $this->makeRequest('GET', '/admin/users'),
            static fn (): Response => Response::html('inner'),
        );
    }

    public function testRequireRoleWithNoRolesForbidsEveryone(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->expectException(HttpException::class);

        (new RequireRole([]))(
            $this->makeRequest('GET', '/x'),
            static fn (): Response => Response::html('inner'),
        );
    }
}
