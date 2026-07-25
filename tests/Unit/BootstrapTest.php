<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use Tests\Support\TestCase;

/**
 * The shared bootstrap and the helper file are loaded once, before the test
 * runner starts recording. Both are written to be safely re-entrant, which is
 * what this exercises: including them a second time must change nothing.
 */
final class BootstrapTest extends TestCase
{
    public function testTheBootstrapIsSafeToIncludeTwice(): void
    {
        $before = Config::get('app.name');

        require base_path('src/bootstrap.php');

        self::assertSame($before, Config::get('app.name'));
        self::assertTrue(function_exists('base_path'));
        self::assertTrue(class_exists(Config::class));
    }

    public function testTheHelperFileGuardsEveryDeclaration(): void
    {
        $helpers = [
            'base_path', 'env', 'e', '__', 'lang', 'url', 'asset', 'config',
            'current_user', 'is_logged_in', 'user_has_role', 'csrf_token',
            'csrf_field', 'method_field', 'info_icon', 'form_input_class',
            'form_button_class', 'partial', 'dd',
        ];

        foreach ($helpers as $helper) {
            self::assertTrue(function_exists($helper), $helper . '() should be autoloaded.');
        }

        // Re-including must hit every function_exists() guard and redeclare
        // nothing — a fatal error here would fail the run outright.
        require base_path('src/Support/helpers.php');

        foreach ($helpers as $helper) {
            self::assertTrue(function_exists($helper), $helper . '() survived the re-include.');
        }
    }

    public function testTheFrontControllerIsAThinWrapperOverTheKernel(): void
    {
        $source = (string) file_get_contents(base_path('public/index.php'));

        self::assertStringContainsString("require dirname(__DIR__) . '/src/bootstrap.php';", $source);
        self::assertStringContainsString('App\Core\App::run();', $source);
    }
}
