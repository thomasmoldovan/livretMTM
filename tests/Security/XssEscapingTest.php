<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Db;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

/**
 * Stored-XSS coverage: a payload written through the application must come
 * back HTML-escaped on every page that renders it.
 */
final class XssEscapingTest extends HttpTestCase
{
    private const PAYLOAD = '<script>alert("xss")</script>';
    private const ATTR_PAYLOAD = '" autofocus onfocus="alert(1)';

    /** @return array<string, array{string}> */
    public static function payloadProvider(): array
    {
        return [
            'script tag'    => [self::PAYLOAD],
            'img onerror'   => ['<img src=x onerror=alert(1)>'],
            'attribute'     => [self::ATTR_PAYLOAD],
            'svg'           => ['<svg/onload=alert(1)>'],
            'javascript.'   => ['javascript:alert(1)'],
            'entity bypass' => ['&lt;script&gt;alert(1)&lt;/script&gt;'],
        ];
    }

    private static function assertEscaped(string $body, string $payload): void
    {
        $escaped = htmlspecialchars($payload, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        if ($escaped !== $payload) {
            self::assertStringNotContainsString($payload, $body, 'The raw payload reached the page unescaped.');
            return;
        }

        // Payloads with nothing to escape are inert as text; what matters is
        // that they never end up driving a URL or a script.
        self::assertStringNotContainsString('href="' . $payload, $body);
        self::assertStringNotContainsString('src="' . $payload, $body);
        self::assertStringNotContainsString('<script>' . $payload, $body);
    }

    #[DataProvider('payloadProvider')]
    public function testUserNamesAreEscapedInTheAdminList(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));
        Factory::user('tutor', ['first_name' => $payload, 'last_name' => $payload]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/users')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testUserNamesAreEscapedInTheEditForm(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));
        $id = Factory::user('tutor', ['first_name' => $payload]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/users/' . $id . '/edit')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testPromotionLabelsAreEscaped(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));
        $id = Factory::promotion(['label' => $payload]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/promotions')), $payload);
        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/promotions/' . $id . '/edit')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testLivretCompanyDataIsEscaped(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));
        $livret = Factory::livret(['company_name' => $payload, 'contract_type' => $payload]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/livrets')), $payload);
        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/livrets/' . $livret['id'])), $payload);
        self::assertEscaped(self::bodyOf($this->call('GET', '/livrets/' . $livret['id'])), $payload);
        self::assertEscaped(self::bodyOf($this->call('GET', '/livrets/' . $livret['id'] . '/s0')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testSectionContentIsEscapedWhenItIsRenderedBack(string $payload): void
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

        self::assertEscaped(self::bodyOf($this->call('GET', '/livrets/' . $livret['id'] . '/s7')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testCompanyActivitiesAreEscaped(string $payload): void
    {
        $livret = Factory::livret();
        $this->actingAs($livret['apprentice_id']);

        $this->post('/livrets/' . $livret['id'] . '/s4', [
            'part'   => 'activities',
            'ccp_no' => '1',
            'rows'   => [['activity_text' => $payload, 'means_text' => $payload]],
        ]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/livrets/' . $livret['id'] . '/s4')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testTheDossierIsEscaped(string $payload): void
    {
        $livret = Factory::livret();
        $this->actingAs($livret['apprentice_id']);

        $this->post('/livrets/' . $livret['id'] . '/s3c', [
            'part'    => 'apprentice',
            'dossier' => [1 => ['context_text' => $payload, 'problematic_text' => $payload]],
        ]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/livrets/' . $livret['id'] . '/s3c')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testTheBehaviourFilledByNameIsEscaped(string $payload): void
    {
        $livret = Factory::livret();
        $this->actingAs($livret['tutor_id']);

        $this->post('/livrets/' . $livret['id'] . '/s2', [
            'moments' => ['debut' => ['filled_on' => '', 'filled_name' => $payload]],
        ]);

        self::assertEscaped(self::bodyOf($this->call('GET', '/livrets/' . $livret['id'] . '/s2')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testFlashMessagesAndValidationErrorsAreEscaped(string $payload): void
    {
        $this->actingAs(Factory::user('admin'));

        $_SESSION['_flash_old'] = [
            'error'  => $payload,
            'errors' => [$payload],
            'old'    => ['label' => $payload, 'year' => $payload],
        ];

        self::assertEscaped(self::bodyOf($this->call('GET', '/admin/promotions/create')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testTheRepopulatedLoginEmailIsEscaped(string $payload): void
    {
        $_SESSION['_flash_old']['old_email'] = $payload;

        self::assertEscaped(self::bodyOf($this->call('GET', '/login')), $payload);
    }

    #[DataProvider('payloadProvider')]
    public function testTheEmailShownOnTheDashboardIsEscaped(string $payload): void
    {
        $id = Factory::user('tutor');
        // Bypass validation to prove the view escapes whatever is in the row.
        Db::execute('UPDATE users SET first_name = ? WHERE id = ?', [$payload, $id]);
        $this->actingAs($id);

        self::assertEscaped(self::bodyOf($this->call('GET', '/dashboard')), $payload);
    }

    public function testTheErrorPageEscapesItsMessage(): void
    {
        $result = $this->runKernel('GET', '/' . rawurlencode(self::PAYLOAD));

        self::assertSame(404, $result['status']);
        self::assertEscaped($result['body'], self::PAYLOAD);

        http_response_code(200);
    }

    public function testEveryViewEscapesItsDynamicOutput(): void
    {
        $offenders = [];

        foreach ($this->viewFiles() as $file) {
            $source = (string) file_get_contents($file);

            preg_match_all('/<\?=\s*(.+?)\s*\?>/s', $source, $matches);

            foreach ($matches[1] as $expression) {
                if ($this->isSafeExpression($expression)) {
                    continue;
                }

                $offenders[] = str_replace(base_path() . '/', '', $file) . ': <?= ' . $expression . ' ?>';
            }
        }

        self::assertSame(
            [],
            $offenders,
            "Every dynamic value printed by a view must go through e():\n" . implode("\n", $offenders),
        );
    }

    /**
     * View-local variables that never carry user input: loop counters, ids
     * read from the seeded reference catalogs, whitelisted enum values, and
     * the shared Tailwind class strings. Each one is proven to be assigned
     * inside the view itself by testTheSafeViewLocalsAreReallyLocal().
     *
     * @var list<string>
     */
    private const SAFE_VIEW_LOCALS = [
        'batId', 'ccp', 'ccpNo', 'classes', 'compId', 'critId',
        'i', 'inputClasses', 'inputCls', 'opinion',
    ];

    /**
     * An echoed expression is safe when it is escaped, is a helper that
     * returns already-escaped HTML, is a numeric cast, or is a comparison
     * whose branches are string literals (CSS classes, "checked", …).
     */
    private function isSafeExpression(string $expression): bool
    {
        $expression = trim($expression);

        // Helpers that return HTML they escaped themselves.
        foreach (['e(', 'partial(', 'csrf_field(', 'method_field(', 'info_icon(', '$content'] as $safe) {
            if (str_starts_with($expression, $safe)) {
                return true;
            }
        }

        // Nothing dynamic at all.
        if (!str_contains($expression, '$')) {
            return true;
        }

        // A documented view-local (loop counter, catalog id, class string).
        if (preg_match('/^\\$(\\w+)$/', $expression, $m) && in_array($m[1], self::SAFE_VIEW_LOCALS, true)) {
            return true;
        }

        // Counting is always numeric.
        if (preg_match('/^[\\d\\s+*()]*count\\(/', $expression)) {
            return true;
        }

        // A numeric cast can never carry markup.
        if (preg_match('/^\(\s*(?:int|integer|float|double)\s*\)/', $expression)) {
            return true;
        }

        // A ternary whose branches are both string literals.
        $literal = "(?:'[^']*'|\"[^\"]*\")";
        if (preg_match('/\?\s*' . $literal . '\s*:\s*' . $literal . '\s*$/', $expression)) {
            return true;
        }

        // In a ternary only the branches reach the page — the condition does not.
        if (preg_match('/^.+?(?<!\?)\?(?!\?|>)(?<then>.+?):(?<else>.+)$/s', $expression, $m)) {
            return $this->isSafeExpression($m['then']) && $this->isSafeExpression($m['else']);
        }

        // Anything left over is safe only if every variable it mentions sits
        // inside a call that escapes it (e) or merely tests it (isset/empty).
        return !str_contains($this->stripNonPrintingCalls($expression), '$');
    }

    /**
     * Remove e()/isset()/empty()/count() calls — innermost first — so what
     * remains is exactly the part of the expression that reaches the page.
     */
    private function stripNonPrintingCalls(string $expression): string
    {
        do {
            $before = $expression;
            $expression = (string) preg_replace(
                '/\b(?:e|isset|empty|count)\((?:[^()]|\([^()]*\))*\)/',
                "''",
                $expression,
            );
        } while ($expression !== $before);

        return $expression;
    }

    public function testTheSafeViewLocalsAreReallyLocal(): void
    {
        $unproven = self::SAFE_VIEW_LOCALS;

        foreach ($this->viewFiles() as $file) {
            $source = (string) file_get_contents($file);

            foreach ($unproven as $index => $name) {
                // "$name = ..." or "foreach (... as $name" / "as $name => ".
                if (preg_match('/\\$' . $name . '\\s*=[^=]/', $source)
                    || preg_match('/as\\s+\\$' . $name . '\\b/', $source)
                    || preg_match('/as\\s+\\$' . $name . '\\s*=>/', $source)
                    || preg_match('/=>\\s*\\$' . $name . '\\b/', $source)) {
                    unset($unproven[$index]);
                }
            }
        }

        self::assertSame(
            [],
            array_values($unproven),
            'These allowlisted names are not assigned by any view — they may be caller-supplied data.',
        );
    }

    /** @return list<string> */
    private function viewFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('views')));

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);
        return $files;
    }
}
