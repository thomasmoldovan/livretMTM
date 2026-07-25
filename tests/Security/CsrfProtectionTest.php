<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Csrf;
use App\Core\HttpException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

/**
 * Every state-changing route must reject a request that does not carry the
 * session's CSRF token. This enumerates the whole POST surface of the app.
 */
final class CsrfProtectionTest extends HttpTestCase
{
    /** @var array{id: int, promotion_id: int, apprentice_id: int, tutor_id: int, trainer_id: int} */
    private array $livret;
    private int $adminId;
    private int $promotionId;
    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->livret      = Factory::livret();
        $this->adminId     = Factory::user('admin');
        $this->promotionId = $this->livret['promotion_id'];
        $this->userId      = Factory::user('tutor');
    }

    /**
     * Every POST route, with a payload that would otherwise succeed.
     *
     * @return array<string, array{string, string}> name => [path template, role]
     */
    public static function writeRouteProvider(): array
    {
        return [
            'logout'                 => ['/logout', 'admin'],
            'settings'               => ['/settings', 'admin'],
            'livret section'         => ['/livrets/{livret}/s2', 'admin'],
            'admin create user'      => ['/admin/users', 'admin'],
            'admin edit user'        => ['/admin/users/{user}/edit', 'admin'],
            'admin toggle user'      => ['/admin/users/{user}/toggle-active', 'admin'],
            'admin create promotion' => ['/admin/promotions', 'admin'],
            'admin edit promotion'   => ['/admin/promotions/{promotion}/edit', 'admin'],
            'admin promotion status' => ['/admin/promotions/{promotion}/status', 'admin'],
            'admin create livret'    => ['/admin/livrets', 'admin'],
            'admin livret status'    => ['/admin/livrets/{livret}/status', 'admin'],
        ];
    }

    private function resolve(string $template): string
    {
        return strtr($template, [
            '{livret}'    => (string) $this->livret['id'],
            '{user}'      => (string) $this->userId,
            '{promotion}' => (string) $this->promotionId,
        ]);
    }

    #[DataProvider('writeRouteProvider')]
    public function testAMissingTokenIsRejected(string $template, string $role): void
    {
        $this->actingAs($this->adminId);

        $this->assertRejected($this->resolve($template), []);
    }

    #[DataProvider('writeRouteProvider')]
    public function testAWrongTokenIsRejected(string $template, string $role): void
    {
        $this->actingAs($this->adminId);
        Csrf::token();

        $this->assertRejected($this->resolve($template), ['_token' => str_repeat('0', 64)]);
    }

    #[DataProvider('writeRouteProvider')]
    public function testATokenFromAnotherSessionIsRejected(string $template, string $role): void
    {
        $this->actingAs($this->adminId);
        $foreignToken = Csrf::token();

        // A fresh session gets a fresh token; the old one must not be accepted.
        $this->startCleanSession();
        $this->resetStatics();
        $this->actingAs($this->adminId);
        Csrf::token();

        $this->assertRejected($this->resolve($template), ['_token' => $foreignToken]);
    }

    #[DataProvider('writeRouteProvider')]
    public function testANonStringTokenIsRejected(string $template, string $role): void
    {
        $this->actingAs($this->adminId);
        Csrf::token();

        $this->assertRejected($this->resolve($template), ['_token' => ['array']]);
    }

    public function testLoginItselfIsCsrfProtected(): void
    {
        Factory::user('admin', ['email' => 'victim@example.test']);

        $this->assertRejected('/login', [
            'email'    => 'victim@example.test',
            'password' => Factory::PASSWORD,
        ]);

        self::assertTrue(\App\Core\Auth::guest(), 'A CSRF-less login must not create a session.');
    }

    public function testTheTokenIsNotLeakedIntoTheUrlOfAnyForm(): void
    {
        $this->actingAs($this->adminId);

        $body = self::bodyOf($this->call('GET', '/admin/users/create'));

        self::assertStringContainsString('name="_token"', $body);
        self::assertStringNotContainsString('?_token=', $body);
    }

    public function testEveryRenderedFormCarriesAToken(): void
    {
        $this->actingAs($this->adminId);

        $pages = [
            '/admin/users/create',
            '/admin/users/' . $this->userId . '/edit',
            '/admin/promotions/create',
            '/admin/promotions/' . $this->promotionId . '/edit',
            '/admin/livrets/create',
            '/admin/livrets/' . $this->livret['id'],
            '/settings',
            '/livrets/' . $this->livret['id'] . '/s2',
        ];

        foreach ($pages as $page) {
            $body = self::bodyOf($this->call('GET', $page));

            if (str_contains($body, '<form')) {
                self::assertStringContainsString('name="_token"', $body, $page);
            }
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function assertRejected(string $path, array $payload): void
    {
        try {
            $this->call('POST', $path, $payload);
            self::fail('Expected ' . $path . ' to reject the request.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode(), $path);
        }
    }
}
