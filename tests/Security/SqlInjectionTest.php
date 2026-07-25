<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Auth;
use App\Core\Db;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;
use Tests\Support\TestDb;

/**
 * Injection payloads pushed through every user-controlled entry point. The
 * schema must survive, the payloads must be stored verbatim (never executed),
 * and no query may return rows it should not.
 */
final class SqlInjectionTest extends HttpTestCase
{
    /** @return array<string, array{string}> */
    public static function payloadProvider(): array
    {
        return [
            'or true'        => ["' OR '1'='1"],
            'comment'        => ["admin'--"],
            'union'          => ["' UNION SELECT id, email, password_hash FROM users --"],
            'stacked drop'   => ["'; DROP TABLE users; --"],
            'stacked update' => ["'; UPDATE users SET role = 'admin'; --"],
            'quote escape'   => ['\\'],
            'null byte'      => ["a\0b"],
            'backtick'       => ['`users`'],
        ];
    }

    #[DataProvider('payloadProvider')]
    public function testLoginRejectsInjectionPayloadsWithoutDamage(string $payload): void
    {
        Factory::user('admin', ['email' => 'admin@example.test']);

        $this->post('/login', ['email' => $payload, 'password' => $payload]);

        self::assertTrue(Auth::guest(), 'Injection must not authenticate anyone.');
        $this->assertSchemaIntact();
    }

    #[DataProvider('payloadProvider')]
    public function testTheUserRoleFilterIsParameterised(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));
        Factory::user('tutor');

        $this->assertOk($this->call('GET', '/admin/users', [], ['role' => $payload]));
        $this->assertSchemaIntact();
    }

    #[DataProvider('payloadProvider')]
    public function testRouteParametersAreParameterised(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));

        // Route params land in WHERE clauses via prepared statements; an
        // injection payload simply resolves to no row.
        foreach ([
            '/admin/users/' . rawurlencode($payload) . '/edit',
            '/admin/promotions/' . rawurlencode($payload) . '/edit',
            '/admin/livrets/' . rawurlencode($payload),
            '/livrets/' . rawurlencode($payload),
        ] as $path) {
            self::assertContains($this->statusFor('GET', $path), [403, 404], $path);
        }

        $this->assertSchemaIntact();
    }

    #[DataProvider('payloadProvider')]
    public function testUserCreationStoresPayloadsAsInertText(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/users', [
            'email'                 => 'payload@example.test',
            'first_name'            => $payload,
            'last_name'             => $payload,
            'role'                  => 'apprentice',
            'password'              => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'is_active'             => '1',
        ]);

        $stored = Db::scalar('SELECT first_name FROM users WHERE email = ?', ['payload@example.test']);

        self::assertSame($payload, $stored, 'The payload must be stored verbatim, not interpreted.');
        $this->assertSchemaIntact();
    }

    #[DataProvider('payloadProvider')]
    public function testPromotionFieldsAreParameterised(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/promotions', [
            'label'      => $payload,
            'year'       => '2026',
            'start_date' => '',
            'end_date'   => '',
        ]);

        self::assertSame($payload, Db::scalar('SELECT label FROM promotions WHERE year = 2026'));
        $this->assertSchemaIntact();
    }

    #[DataProvider('payloadProvider')]
    public function testLivretSectionContentIsParameterised(string $payload): void
    {
        $livret = Factory::livret();
        $this->actingAs($livret['trainer_id']);

        $this->post('/livrets/' . $livret['id'] . '/s7', [
            'meetings' => [
                'debut' => [
                    'meeting_date'     => '',
                    'assessment_text'  => $payload,
                    'action_plan_text' => $payload,
                ],
            ],
        ]);

        self::assertSame(
            $payload,
            Db::scalar('SELECT assessment_text FROM livret_review_meetings WHERE livret_id = ?', [$livret['id']]),
        );
        $this->assertSchemaIntact();
    }

    public function testTheStatusColumnCannotBeExtendedThroughStringConcatenation(): void
    {
        // Admin\LivretController builds part of its UPDATE by concatenation;
        // only a whitelisted status may ever reach it.
        $livret = Factory::livret(['status' => 'draft']);
        $this->actingAs(Factory::user('admin'));

        foreach (["completed", "archived", "draft", "in_progress"] as $allowed) {
            $this->post('/admin/livrets/' . $livret['id'] . '/status', ['status' => $allowed]);
            self::assertSame($allowed, Db::scalar('SELECT status FROM livrets WHERE id = ?', [$livret['id']]));
        }

        foreach (self::payloadProvider() as [$payload]) {
            $this->post('/admin/livrets/' . $livret['id'] . '/status', ['status' => $payload]);
            self::assertSame('in_progress', Db::scalar('SELECT status FROM livrets WHERE id = ?', [$livret['id']]));
        }

        $this->assertSchemaIntact();
    }

    public function testASessionIdentityCannotCarryInjection(): void
    {
        Factory::user('admin');
        $_SESSION['auth_user_id'] = "1 OR 1=1";

        self::assertNull(Auth::user());
        $this->assertSchemaIntact();
    }

    /**
     * The one place in src/ that builds SQL by interpolation, with the reason
     * it is safe. Anything new showing up here is a finding, not a fixture.
     *
     * @var array<string, string>
     */
    private const AUDITED_INTERPOLATIONS = [
        // $timestamp comes from a match() over an already-whitelisted status
        // and is one of three fixed literals; it is never user input.
        'LivretController.php' => 'UPDATE livrets SET status = ?{$…} WHERE id = ?',
    ];

    public function testNoQueryInTheCodebaseInterpolatesUnauditedInput(): void
    {
        $offenders = [];

        foreach ($this->phpFilesUnder(base_path('src')) as $file) {
            $audited = self::AUDITED_INTERPOLATIONS[basename($file)] ?? null;

            foreach ($this->interpolatedStringsIn((string) file_get_contents($file)) as $literal) {
                if (!preg_match('/\b(SELECT|INSERT INTO|UPDATE|DELETE FROM|WHERE|VALUES)\b/', $literal)) {
                    continue;
                }

                if ($audited !== null && str_contains($literal, $audited)) {
                    continue;
                }

                $offenders[] = basename($file) . ': ' . trim($literal);
            }
        }

        self::assertSame(
            [],
            $offenders,
            "SQL must never interpolate values — use a placeholder:\n" . implode("\n", $offenders),
        );
    }

    /**
     * Every double-quoted string in the source that performs interpolation,
     * returned with its literal parts joined (variables shown as {$…}).
     *
     * Single-quoted strings cannot interpolate, so PHP's own tokenizer is the
     * reliable way to tell the two apart.
     *
     * @return list<string>
     */
    private function interpolatedStringsIn(string $source): array
    {
        $strings = [];
        $current = null;

        foreach (token_get_all($source) as $token) {
            if ($token === '"') {
                if ($current === null) {
                    $current = ['text' => '', 'interpolated' => false];
                    continue;
                }

                if ($current['interpolated']) {
                    $strings[] = $current['text'];
                }
                $current = null;
                continue;
            }

            if ($current === null) {
                continue;
            }

            if (is_array($token)) {
                if ($token[0] === T_ENCAPSED_AND_WHITESPACE) {
                    $current['text'] .= $token[1];
                    continue;
                }

                if ($token[0] === T_CURLY_OPEN) {
                    // "{$var}" — the T_VARIABLE that follows carries the name.
                    $current['interpolated'] = true;
                    continue;
                }

                if (in_array($token[0], [T_VARIABLE, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                    $current['interpolated'] = true;
                    $current['text'] .= '{$…}';
                }
            }
        }

        return $strings;
    }

    public function testTheAuditedInterpolationsStillExist(): void
    {
        // Guards against the allowlist above quietly going stale.
        $source = (string) file_get_contents(base_path('src/Controllers/Admin/LivretController.php'));

        self::assertStringContainsString('UPDATE livrets SET status = ?{$timestamp}', $source);
    }

    /** @return list<string> */
    private function phpFilesUnder(string $directory): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    private function assertSchemaIntact(): void
    {
        $tables = array_map(
            'strval',
            Db::connection()->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN),
        );

        self::assertEqualsCanonicalizing(TestDb::tables(), $tables, 'The schema must be untouched.');
    }
}
