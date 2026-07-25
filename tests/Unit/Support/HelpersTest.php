<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Core\Csrf;
use App\Core\Db;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\TestCase;

final class HelpersTest extends TestCase
{
    // ---------------------------------------------------------------- paths

    public function testBasePathPointsAtTheProjectRoot(): void
    {
        self::assertSame(dirname(__DIR__, 3), base_path());
        self::assertFileExists(base_path('composer.json'));
    }

    public function testBasePathAppendsASubPathWithoutDoublingSeparators(): void
    {
        self::assertSame(base_path() . DIRECTORY_SEPARATOR . 'views', base_path('views'));
        self::assertSame(base_path() . DIRECTORY_SEPARATOR . 'views', base_path('/views'));
        self::assertSame(base_path() . DIRECTORY_SEPARATOR . 'views', base_path('\\views'));
    }

    // ------------------------------------------------------------------ env

    #[DataProvider('envCastProvider')]
    public function testEnvCastsTheCommonStringLiterals(string $raw, mixed $expected): void
    {
        $_ENV['LIVRET_HELPER_PROBE'] = $raw;

        try {
            self::assertSame($expected, env('LIVRET_HELPER_PROBE'));
        } finally {
            unset($_ENV['LIVRET_HELPER_PROBE']);
        }
    }

    /** @return array<string, array{string, mixed}> */
    public static function envCastProvider(): array
    {
        return [
            'true'    => ['true', true],
            '(true)'  => ['(TRUE)', true],
            'false'   => ['false', false],
            '(false)' => ['(False)', false],
            'null'    => ['null', null],
            '(null)'  => ['(null)', null],
            'empty'   => ['empty', ''],
            '(empty)' => ['(empty)', ''],
            'plain'   => ['some-value', 'some-value'],
        ];
    }

    public function testEnvFallsBackToTheDefault(): void
    {
        self::assertNull(env('LIVRET_NOT_SET_ANYWHERE'));
        self::assertSame('fallback', env('LIVRET_NOT_SET_ANYWHERE', 'fallback'));
    }

    public function testEnvPrefersEnvOverServerOverGetenv(): void
    {
        putenv('LIVRET_HELPER_PROBE=from-getenv');
        $_SERVER['LIVRET_HELPER_PROBE'] = 'from-server';

        try {
            self::assertSame('from-server', env('LIVRET_HELPER_PROBE'));

            $_ENV['LIVRET_HELPER_PROBE'] = 'from-env';
            self::assertSame('from-env', env('LIVRET_HELPER_PROBE'));
        } finally {
            putenv('LIVRET_HELPER_PROBE');
            unset($_ENV['LIVRET_HELPER_PROBE'], $_SERVER['LIVRET_HELPER_PROBE']);
        }
    }

    // ------------------------------------------------------------- escaping

    #[DataProvider('escapeProvider')]
    public function testEEscapesEveryHtmlSensitiveCharacter(mixed $input, string $expected): void
    {
        self::assertSame($expected, e($input));
    }

    /** @return array<string, array{mixed, string}> */
    public static function escapeProvider(): array
    {
        return [
            'script tag'    => ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            'double quote'  => ['" onmouseover="alert(1)', '&quot; onmouseover=&quot;alert(1)'],
            'single quote'  => ["' onclick='alert(1)", '&#039; onclick=&#039;alert(1)'],
            'ampersand'     => ['a & b', 'a &amp; b'],
            'null'          => [null, ''],
            'integer'       => [42, '42'],
            'accented text' => ['Déjà vu', 'Déjà vu'],
            'invalid utf8'  => ["bad\xB1seq", 'bad�seq'],
        ];
    }

    // ---------------------------------------------------------- translation

    public function testTranslatesADotNotationKey(): void
    {
        self::assertSame('Tableau de bord', __('nav.dashboard'));
    }

    public function testTranslationSubstitutesPlaceholders(): void
    {
        self::assertSame('Bienvenue, Marie Durand.', __('auth.welcome_back', ['name' => 'Marie Durand']));
    }

    public function testMissingTranslationKeysFallBackToTheKey(): void
    {
        self::assertSame('nav.does_not_exist', __('nav.does_not_exist'));
        self::assertSame('totally.missing', __('totally.missing'));
    }

    public function testTranslationOfANonStringNodeFallsBackToTheKey(): void
    {
        self::assertSame('nav', __('nav'), 'A group of strings is not itself a string.');
    }

    public function testLangReturnsRawValuesIncludingArrays(): void
    {
        $roles = lang('roles');

        self::assertIsArray($roles);
        self::assertSame('Apprenant·e', $roles['apprentice']);
        self::assertSame('Apprenant·e', lang('roles.apprentice'));
    }

    public function testLangFallsBackToTheGivenDefault(): void
    {
        self::assertNull(lang('nothing.here'));
        self::assertSame('fallback', lang('nothing.here', 'fallback'));
    }

    // ---------------------------------------------------------------- urls

    public function testUrlAndAssetAreSubfolderAware(): void
    {
        self::assertSame('http://localhost/livret/public', url());
        self::assertSame('http://localhost/livret/public/login', url('/login'));
        self::assertStringStartsWith('http://localhost/livret/public/assets/css/app.css', asset('css/app.css'));
    }

    public function testAssetAppendsACacheBusterForFilesThatExist(): void
    {
        self::assertMatchesRegularExpression('/\?v=\d+$/', asset('css/app.css'));
        self::assertMatchesRegularExpression('/\?v=\d+$/', asset('/css/app.css'));
    }

    public function testAssetOmitsTheCacheBusterForMissingFiles(): void
    {
        self::assertSame('http://localhost/livret/public/assets/css/nope.css', asset('css/nope.css'));
    }

    public function testConfigHelperReadsTheConfiguration(): void
    {
        self::assertSame('testing', config('app.env'));
        self::assertSame('fallback', config('app.nope', 'fallback'));
    }

    // ------------------------------------------------------------- identity

    public function testIdentityHelpersReflectTheGuestState(): void
    {
        self::assertNull(current_user());
        self::assertFalse(is_logged_in());
        self::assertFalse(user_has_role('admin'));
    }

    public function testIdentityHelpersReflectTheLoggedInUser(): void
    {
        $id = Factory::user('trainer', ['email' => 'helper@example.test']);
        $this->actingAs($id);

        self::assertSame('helper@example.test', current_user()['email']);
        self::assertTrue(is_logged_in());
        self::assertTrue(user_has_role('trainer', 'admin'));
        self::assertFalse(user_has_role('apprentice'));
    }

    // ----------------------------------------------------------------- form

    public function testCsrfHelpersMirrorTheCsrfClass(): void
    {
        self::assertSame(Csrf::token(), csrf_token());
        self::assertSame(Csrf::field(), csrf_field());
        self::assertStringContainsString(csrf_token(), csrf_field());
    }

    public function testMethodFieldRendersAnUppercasedEscapedInput(): void
    {
        self::assertSame('<input type="hidden" name="_method" value="DELETE">', method_field('delete'));
        self::assertSame(
            '<input type="hidden" name="_method" value="&quot;&gt;&lt;SCRIPT&gt;">',
            method_field('"><script>'),
        );
    }

    public function testFormClassHelpersReturnNonEmptyClassStrings(): void
    {
        self::assertNotSame('', form_input_class());
        self::assertNotSame('', form_button_class());
        self::assertStringContainsString('rounded', form_input_class());
        self::assertStringContainsString('bg-navy', form_button_class());
    }

    public function testPartialRendersAViewFragment(): void
    {
        self::assertStringContainsString('Aide', partial('partials/info-icon', ['text' => 'Aide']));
    }

    // ------------------------------------------------------------ tooltips

    public function testInfoIconIsShownByDefault(): void
    {
        self::assertStringContainsString('Explication', info_icon('Explication'));
    }

    public function testInfoIconIsShownWhenTheUserKeepsTooltipsOn(): void
    {
        $this->actingAs(Factory::user('tutor'));

        self::assertStringContainsString('Explication', info_icon('Explication'));
    }

    public function testInfoIconIsHiddenWhenTheUserTurnedTooltipsOff(): void
    {
        $id = Factory::user('tutor');
        Db::execute('UPDATE users SET show_tooltips = 0 WHERE id = ?', [$id]);
        $this->actingAs($id);

        self::assertSame('', info_icon('Explication'));
    }

    public function testInfoIconEscapesItsText(): void
    {
        self::assertStringNotContainsString('<script>', info_icon('<script>alert(1)</script>'));
    }

    // ------------------------------------------------------------------- dd

    public function testDdDumpsAndExitsWithAFailureCode(): void
    {
        // dd() terminates the process, so it is exercised in a child process.
        $script = <<<'PHP'
        require %s;
        dd(['secret' => 'value']);
        PHP;

        $command = sprintf(
            'php -r %s 2>&1',
            escapeshellarg(sprintf($script, var_export(base_path('vendor/autoload.php'), true))),
        );

        exec($command, $output, $exitCode);
        $printed = implode("\n", $output);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('secret', $printed);
        self::assertStringContainsString('<pre', $printed);
    }
}
