<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\View;
use RuntimeException;
use Tests\Support\TestCase;

final class ViewTest extends TestCase
{
    public function testRenderPartialReturnsTheTemplateOutput(): void
    {
        $html = View::renderPartial('partials/info-icon', ['text' => 'Une aide']);

        self::assertStringContainsString('Une aide', $html);
    }

    public function testRenderPartialAcceptsDotNotation(): void
    {
        $slash = View::renderPartial('partials/info-icon', ['text' => 'x']);
        $dot   = View::renderPartial('partials.info-icon', ['text' => 'x']);

        self::assertSame($slash, $dot);
    }

    public function testRenderPartialDoesNotLeakDataBetweenCalls(): void
    {
        View::renderPartial('partials/info-icon', ['text' => 'first']);
        $second = View::renderPartial('partials/info-icon', ['text' => 'second']);

        self::assertStringNotContainsString('first', $second);
    }

    public function testRenderWrapsTheTemplateInALayout(): void
    {
        $html = View::render('errors/generic', [
            'title'   => 'Page introuvable',
            'status'  => 404,
            'message' => 'Rien ici.',
        ], 'layouts/auth');

        self::assertStringContainsString('<!doctype html>', $html);
        self::assertStringContainsString('Rien ici.', $html);
    }

    public function testRenderWithoutALayoutReturnsTheBareTemplate(): void
    {
        $html = View::render('errors/generic', [
            'title'   => 'Erreur',
            'status'  => 500,
            'message' => 'Boom',
        ], null);

        self::assertStringNotContainsString('<!doctype html>', $html);
        self::assertStringContainsString('Boom', $html);
    }

    public function testMissingTemplateThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('View not found: does/not/exist');

        View::renderPartial('does/not/exist');
    }

    public function testTemplateNamesCannotEscapeTheViewsDirectory(): void
    {
        $this->expectException(RuntimeException::class);

        // "." is rewritten to "/", so a traversal attempt lands on a path that
        // does not exist rather than reading an arbitrary file.
        View::renderPartial('../../.env');
    }
}
