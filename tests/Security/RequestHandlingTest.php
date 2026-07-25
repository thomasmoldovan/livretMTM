<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

/** Exposes Controller::back() so the redirect it builds can be inspected. */
final class BackProbe extends Controller
{
    public function to(Request $request): Response
    {
        return $this->back($request);
    }
}

final class RequestHandlingTest extends HttpTestCase
{
    // ------------------------------------------------- method spoofing

    public function testTheMethodOverrideOnlyReachesWriteVerbs(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI']    = '/settings';

        foreach (['PUT', 'PATCH', 'DELETE'] as $verb) {
            $_POST = ['_method' => $verb];
            self::assertSame($verb, Request::capture()->method);
        }

        foreach (['GET', 'HEAD', 'OPTIONS', 'TRACE', 'CONNECT', ''] as $verb) {
            $_POST = ['_method' => $verb];
            self::assertSame('POST', Request::capture()->method, $verb . ' must not be spoofable.');
        }
    }

    public function testTheOverrideCannotTurnAGetIntoAWrite(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI']    = '/settings';
        $_POST = ['_method' => 'DELETE'];

        self::assertSame('GET', Request::capture()->method);
    }

    public function testASpoofedVerbStillCannotReachAPostOnlyRoute(): void
    {
        $this->actingAs(Factory::user('admin'));

        // No PUT/PATCH/DELETE route exists, so a spoofed verb finds nothing.
        foreach (['PUT', 'PATCH', 'DELETE'] as $verb) {
            $this->assertStatus(404, $verb, '/settings', ['_token' => $this->csrfToken()]);
        }
    }

    // --------------------------------------------------- mass assignment

    public function testTheSettingsFormOnlyEverWritesTheTooltipFlag(): void
    {
        $id = Factory::user('tutor', ['email' => 'settings@example.test']);
        $this->actingAs($id);

        $before = Db::fetch('SELECT * FROM users WHERE id = ?', [$id]);

        $this->post('/settings', [
            'show_tooltips' => '1',
            'email'         => 'hijacked@example.test',
            'role'          => 'admin',
            'is_active'     => '0',
            'password_hash' => 'nope',
            'first_name'    => 'Hijacked',
        ]);

        $after = Db::fetch('SELECT * FROM users WHERE id = ?', [$id]);

        self::assertSame($before['email'], $after['email']);
        self::assertSame($before['role'], $after['role']);
        self::assertSame($before['is_active'], $after['is_active']);
        self::assertSame($before['password_hash'], $after['password_hash']);
        self::assertSame($before['first_name'], $after['first_name']);
    }

    public function testALivretCannotBeReassignedThroughTheStatusForm(): void
    {
        $this->actingAs(Factory::user('admin'));
        $livret   = Factory::livret();
        $outsider = Factory::user('tutor');

        $this->post('/admin/livrets/' . $livret['id'] . '/status', [
            'status'          => 'in_progress',
            'tutor_user_id'   => (string) $outsider,
            'apprentice_user_id' => (string) $outsider,
            'company_name'    => 'Rewritten',
        ]);

        $row = Db::fetch('SELECT * FROM livrets WHERE id = ?', [$livret['id']]);

        self::assertSame($livret['tutor_id'], (int) $row['tutor_user_id']);
        self::assertSame($livret['apprentice_id'], (int) $row['apprentice_user_id']);
        self::assertSame('ACME SA', $row['company_name']);
    }

    public function testALivretCannotBeCreatedInANonDraftStatus(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/livrets', [
            'promotion_id'  => (string) Factory::promotion(),
            'apprentice_id' => (string) Factory::user('apprentice'),
            'tutor_id'      => (string) Factory::user('tutor'),
            'trainer_id'    => (string) Factory::user('trainer'),
            'company_name'  => 'ACME',
            'contract_type' => 'Apprentissage',
            'status'        => 'archived',
        ]);

        self::assertSame('draft', Db::scalar('SELECT status FROM livrets LIMIT 1'));
    }

    // -------------------------------------------------- path handling

    /** @return array<string, array{string}> */
    public static function traversalProvider(): array
    {
        return [
            'parent'        => ['../../.env'],
            'encoded'       => ['%2e%2e%2f%2e%2e%2f.env'],
            'absolute'      => ['/etc/passwd'],
            'null byte'     => ["s2\0.php"],
            'dotted view'   => ['..layouts.app'],
        ];
    }

    #[DataProvider('traversalProvider')]
    public function testSectionKeysCannotTraverseTheFilesystem(string $key): void
    {
        $livret = Factory::livret();
        $this->actingAs($livret['apprentice_id']);

        $status = $this->statusFor('GET', '/livrets/' . $livret['id'] . '/' . $key);

        self::assertContains($status, [403, 404], $key);
    }

    public function testAPathThatIsNotARouteNeverExecutesAFile(): void
    {
        $result = $this->runKernel('GET', '/src/Core/Db.php');

        self::assertSame(404, $result['status']);
        self::assertStringNotContainsString('PDO', $result['body']);

        http_response_code(200);
    }

    // ------------------------------------------------- redirect handling

    public function testTheApplicationOnlyEverRedirectsToItsOwnBaseUrl(): void
    {
        $this->actingAs(Factory::user('admin'));

        foreach ([
            ['GET', '/'],
            ['POST', '/logout'],
        ] as [$method, $path]) {
            $this->startCleanSession();
            $this->resetStatics();
            $this->actingAs(Factory::user('admin'));

            $response = $method === 'POST' ? $this->post($path) : $this->call($method, $path);
            $location = self::locationOf($response);

            self::assertNotNull($location);
            self::assertStringStartsWith(url(), $location, $path);
        }
    }

    public function testBackTrustsTheRefererHeaderAndSoIsNotUsedOnAnyRoute(): void
    {
        // Controller::back() mirrors HTTP_REFERER, which an attacker controls.
        // It must therefore stay unused by the routed controllers — this test
        // fails the moment someone wires it up.
        $probe = new BackProbe();
        $request = $this->makeRequest('POST', '/settings', [], [], [
            'HTTP_REFERER' => 'https://evil.example/phish',
        ]);

        self::assertSame('https://evil.example/phish', self::locationOf($probe->to($request)));

        $callers = [];
        foreach (glob(base_path('src/Controllers/*.php')) ?: [] as $file) {
            $callers = array_merge($callers, $this->backCallsIn($file));
        }
        foreach (glob(base_path('src/Controllers/Admin/*.php')) ?: [] as $file) {
            $callers = array_merge($callers, $this->backCallsIn($file));
        }

        self::assertSame(
            [],
            $callers,
            'Controller::back() reflects the Referer header — validate the target before using it.',
        );
    }

    /** @return list<string> */
    private function backCallsIn(string $file): array
    {
        $source = (string) file_get_contents($file);

        return preg_match('/\$this->back\s*\(/', $source) ? [basename($file)] : [];
    }
}
