<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\HttpException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

/**
 * The route guard matrix: every route, every role, including guests.
 *
 * Guests are redirected to /login (302); authenticated users without the
 * required role get a 403. Nothing behind the guard may render.
 */
final class AccessControlTest extends HttpTestCase
{
    /** @var array{id: int, promotion_id: int, apprentice_id: int, tutor_id: int, trainer_id: int} */
    private array $livret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->livret = Factory::livret();
    }

    private function resolve(string $template): string
    {
        return strtr($template, [
            '{livret}'    => (string) $this->livret['id'],
            '{user}'      => (string) $this->livret['tutor_id'],
            '{promotion}' => (string) $this->livret['promotion_id'],
        ]);
    }

    /** @return array<string, array{string, string}> */
    public static function publicRouteProvider(): array
    {
        return [
            'root'       => ['GET', '/'],
            'login form' => ['GET', '/login'],
            'login post' => ['POST', '/login'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function authenticatedRouteProvider(): array
    {
        return [
            'logout'          => ['POST', '/logout'],
            'dashboard'       => ['GET', '/dashboard'],
            'settings form'   => ['GET', '/settings'],
            'settings save'   => ['POST', '/settings'],
            'livret overview' => ['GET', '/livrets/{livret}'],
            'livret section'  => ['GET', '/livrets/{livret}/s2'],
            'livret save'     => ['POST', '/livrets/{livret}/s2'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function adminRouteProvider(): array
    {
        return [
            'users index'      => ['GET', '/admin/users'],
            'users create'     => ['GET', '/admin/users/create'],
            'users store'      => ['POST', '/admin/users'],
            'users edit'       => ['GET', '/admin/users/{user}/edit'],
            'users update'     => ['POST', '/admin/users/{user}/edit'],
            'users toggle'     => ['POST', '/admin/users/{user}/toggle-active'],
            'promotions index' => ['GET', '/admin/promotions'],
            'promotions create'=> ['GET', '/admin/promotions/create'],
            'promotions store' => ['POST', '/admin/promotions'],
            'promotions edit'  => ['GET', '/admin/promotions/{promotion}/edit'],
            'promotions update'=> ['POST', '/admin/promotions/{promotion}/edit'],
            'promotions status'=> ['POST', '/admin/promotions/{promotion}/status'],
            'livrets index'    => ['GET', '/admin/livrets'],
            'livrets create'   => ['GET', '/admin/livrets/create'],
            'livrets store'    => ['POST', '/admin/livrets'],
            'livrets show'     => ['GET', '/admin/livrets/{livret}'],
            'livrets status'   => ['POST', '/admin/livrets/{livret}/status'],
        ];
    }

    // ------------------------------------------------------------- guests

    #[DataProvider('authenticatedRouteProvider')]
    public function testGuestsAreRedirectedFromAuthenticatedRoutes(string $method, string $template): void
    {
        $response = $this->call($method, $this->resolve($template));

        self::assertSame(302, self::statusOf($response), $template);
        self::assertSame(url('/login'), self::locationOf($response), $template);
        self::assertSame('', self::bodyOf($response), 'No content may leak to a guest.');
    }

    #[DataProvider('adminRouteProvider')]
    public function testGuestsAreRedirectedFromAdminRoutes(string $method, string $template): void
    {
        $response = $this->call($method, $this->resolve($template));

        self::assertSame(302, self::statusOf($response), $template);
        self::assertSame(url('/login'), self::locationOf($response), $template);
    }

    #[DataProvider('publicRouteProvider')]
    public function testPublicRoutesStayReachableForGuests(string $method, string $path): void
    {
        try {
            $status = self::statusOf($this->call($method, $path));
        } catch (HttpException $e) {
            // POST /login without a token is a CSRF rejection, not a guard.
            $status = $e->getStatusCode();
        }

        self::assertContains($status, [200, 302, 403], $path);
    }

    // ------------------------------------------------------- non-admin roles

    /** @return array<string, array{string}> */
    public static function nonAdminRoleProvider(): array
    {
        return [
            'apprentice' => ['apprentice'],
            'tutor'      => ['tutor'],
            'trainer'    => ['trainer'],
        ];
    }

    #[DataProvider('nonAdminRoleProvider')]
    public function testNonAdminRolesAreForbiddenFromEveryAdminRoute(string $role): void
    {
        $this->actingAs(Factory::user($role));

        foreach (self::adminRouteProvider() as $name => [$method, $template]) {
            $path = $this->resolve($template);

            try {
                $response = $this->call($method, $path);
                self::fail("{$role} reached {$name} ({$path}) with status " . self::statusOf($response));
            } catch (HttpException $e) {
                self::assertSame(403, $e->getStatusCode(), "{$role} on {$name}");
            }
        }
    }

    public function testAdminsReachTheirOwnRoutes(): void
    {
        $this->actingAs(Factory::user('admin'));

        foreach (self::adminRouteProvider() as $name => [$method, $template]) {
            if ($method !== 'GET') {
                continue;
            }

            $this->assertOk($this->call($method, $this->resolve($template)));
        }
    }

    // ------------------------------------------------- deactivated accounts

    public function testADeactivatedAccountLosesAccessImmediately(): void
    {
        $id = Factory::user('admin');
        $this->actingAs($id);
        $this->assertOk($this->call('GET', '/admin/users'));

        \App\Core\Db::execute('UPDATE users SET is_active = 0 WHERE id = ?', [$id]);
        $this->resetStatics();

        $response = $this->call('GET', '/dashboard');

        self::assertSame(302, self::statusOf($response));
        self::assertSame(url('/login'), self::locationOf($response));
    }

    public function testADeletedAccountLosesAccessImmediately(): void
    {
        $id = Factory::user('admin');
        $this->actingAs($id);

        \App\Core\Db::execute('DELETE FROM users WHERE id = ?', [$id]);
        $this->resetStatics();

        self::assertSame(302, self::statusOf($this->call('GET', '/dashboard')));
    }

    public function testAForgedSessionUserIdGrantsNothing(): void
    {
        $_SESSION['auth_user_id'] = 999999;

        $response = $this->call('GET', '/dashboard');

        self::assertSame(302, self::statusOf($response));
        self::assertSame(url('/login'), self::locationOf($response));
    }
}
