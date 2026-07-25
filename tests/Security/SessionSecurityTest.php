<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class SessionSecurityTest extends HttpTestCase
{
    public function testTheSessionCookieIsHttpOnlyAndSameSiteLax(): void
    {
        $this->closeSession();
        Session::start();

        $params = session_get_cookie_params();

        self::assertTrue($params['httponly'], 'JavaScript must not be able to read the session cookie.');
        self::assertSame('Lax', $params['samesite'], 'SameSite=Lax blocks the simplest CSRF vectors.');
    }

    public function testTheSessionCookieIsMarkedSecureWhenTheAppUrlIsHttps(): void
    {
        // config/config.php derives the flag from APP_URL, so both branches are
        // exercised by re-reading the config file with a patched environment.
        $original = $_ENV['APP_URL'];

        try {
            $_ENV['APP_URL'] = 'https://livret.example.test';
            $https = require base_path('config/config.php');
            self::assertTrue($https['session']['secure']);

            $_ENV['APP_URL'] = 'http://livret.example.test';
            $http = require base_path('config/config.php');
            self::assertFalse($http['session']['secure']);
        } finally {
            $_ENV['APP_URL'] = $original;
        }
    }

    public function testLoggingInRotatesTheSessionId(): void
    {
        Factory::user('admin', ['email' => 'rotate@example.test']);
        $before = session_id();

        $this->post('/login', ['email' => 'rotate@example.test', 'password' => Factory::PASSWORD]);

        self::assertNotSame($before, session_id(), 'Session fixation: the id must change at login.');
    }

    public function testAPreSetSessionIdIsNotHonouredAfterLogin(): void
    {
        // An attacker who fixes the victim's session id must not end up sharing
        // the authenticated session.
        Factory::user('tutor', ['email' => 'victim@example.test']);
        $attackerSessionId = session_id();

        $this->post('/login', ['email' => 'victim@example.test', 'password' => Factory::PASSWORD]);

        self::assertNotSame($attackerSessionId, session_id());
        self::assertTrue(Auth::check());
    }

    public function testLoggingOutRotatesTheSessionIdAndDropsTheIdentity(): void
    {
        $this->actingAs(Factory::user('trainer'));
        $before = session_id();

        $this->post('/logout');

        self::assertNotSame($before, session_id());
        self::assertArrayNotHasKey('auth_user_id', $_SESSION);
        self::assertTrue(Auth::guest());
    }

    public function testTheCsrfTokenSurvivesLoginButIsPerSession(): void
    {
        $tokenBefore = Csrf::token();
        Factory::user('admin', ['email' => 'token@example.test']);

        $this->post('/login', ['email' => 'token@example.test', 'password' => Factory::PASSWORD]);

        self::assertSame($tokenBefore, Csrf::token(), 'Regenerating the id keeps the session payload.');

        $this->startCleanSession();

        self::assertNotSame($tokenBefore, Csrf::token(), 'A new session gets a new token.');
    }

    public function testFlashMessagesDoNotSurviveTwoRequests(): void
    {
        $this->closeSession();
        Session::start();

        Session::flash('error', 'Identifiants invalides');

        session_write_close();
        Session::start();
        self::assertTrue(Session::hasFlash('error'));

        session_write_close();
        Session::start();
        self::assertFalse(Session::hasFlash('error'), 'A flash must not linger for a third request.');
    }

    public function testTheSessionCarriesOnlyAnIdentifierNotTheUserRecord(): void
    {
        $this->actingAs(Factory::user('admin', ['email' => 'stored@example.test']));

        $serialised = serialize($_SESSION);

        self::assertStringNotContainsString('password', $serialised);
        self::assertStringNotContainsString('stored@example.test', $serialised);
        self::assertStringNotContainsString('admin', $serialised);
    }

    public function testTheSessionNameIsNotThePhpDefault(): void
    {
        $this->closeSession();
        Session::start();

        self::assertSame('livret_session', session_name());
        self::assertNotSame('PHPSESSID', session_name());
    }

    public function testTheConfiguredLifetimeIsApplied(): void
    {
        $this->closeSession();
        Session::start();

        self::assertSame(
            ((int) config('session.lifetime')) * 60,
            session_get_cookie_params()['lifetime'],
        );
    }

    public function testDestroyingTheSessionRemovesEveryValue(): void
    {
        $this->actingAs(Factory::user('admin'));
        Csrf::token();

        Session::destroy();

        self::assertSame([], $_SESSION);
        self::assertSame(PHP_SESSION_NONE, session_status());
    }
}
