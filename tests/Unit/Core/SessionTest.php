<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Session;
use Tests\Support\TestCase;

final class SessionTest extends TestCase
{
    public function testPutGetHasForget(): void
    {
        self::assertNull(Session::get('missing'));
        self::assertSame('default', Session::get('missing', 'default'));
        self::assertFalse(Session::has('missing'));

        Session::put('key', 'value');

        self::assertTrue(Session::has('key'));
        self::assertSame('value', Session::get('key'));

        Session::forget('key');

        self::assertFalse(Session::has('key'));
        self::assertNull(Session::get('key'));
    }

    public function testForgettingAnAbsentKeyIsHarmless(): void
    {
        Session::forget('never-set');

        self::assertFalse(Session::has('never-set'));
    }

    public function testFlashIsOnlyReadableOnTheNextRequest(): void
    {
        $this->closeSession();
        Session::start();

        Session::flash('success', 'Enregistré');

        // Same request: not yet readable.
        self::assertFalse(Session::hasFlash('success'));
        self::assertNull(Session::getFlash('success'));

        // Next request ages the flash bag.
        session_write_close();
        Session::start();

        self::assertTrue(Session::hasFlash('success'));
        self::assertSame('Enregistré', Session::getFlash('success'));

        // And the one after that drops it.
        session_write_close();
        Session::start();

        self::assertFalse(Session::hasFlash('success'));
        self::assertSame('fallback', Session::getFlash('success', 'fallback'));
    }

    public function testStartIsIdempotentWhenASessionIsAlreadyActive(): void
    {
        $this->closeSession();
        Session::start();

        $id = session_id();
        Session::put('kept', true);

        Session::start();

        self::assertSame($id, session_id());
        self::assertTrue(Session::get('kept'));
    }

    public function testStartAppliesTheHardenedCookieParameters(): void
    {
        $this->closeSession();
        Session::start();

        $params = session_get_cookie_params();

        self::assertTrue($params['httponly'], 'The session cookie must be HttpOnly.');
        self::assertSame('Lax', $params['samesite'], 'The session cookie must be SameSite=Lax.');
        self::assertSame(120 * 60, $params['lifetime']);
        self::assertSame('/', $params['path']);
        self::assertSame('livret_session', session_name());
    }

    public function testRegenerateIssuesANewIdAndKeepsTheData(): void
    {
        $this->closeSession();
        Session::start();

        Session::put('user', 42);
        $before = session_id();

        Session::regenerate();

        self::assertNotSame($before, session_id());
        self::assertSame(42, Session::get('user'));
    }

    public function testDestroyClearsTheDataAndEndsTheSession(): void
    {
        $this->closeSession();
        Session::start();
        Session::put('user', 42);

        Session::destroy();

        self::assertSame([], $_SESSION);
        self::assertSame(PHP_SESSION_NONE, session_status());
    }

    public function testDestroyWithoutCookiesSkipsTheCookieExpiry(): void
    {
        $useCookies = (string) ini_get('session.use_cookies');
        ini_set('session.use_cookies', '0');

        try {
            $this->closeSession();
            Session::start();
            Session::put('user', 42);

            Session::destroy();

            self::assertSame([], $_SESSION);
            self::assertSame(PHP_SESSION_NONE, session_status());
        } finally {
            ini_set('session.use_cookies', $useCookies);
        }
    }
}
