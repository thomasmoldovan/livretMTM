<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use App\Core\Db;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class AuthControllerTest extends HttpTestCase
{
    public function testTheLoginPageRendersForGuests(): void
    {
        $response = $this->call('GET', '/login');

        $this->assertOk($response);
        $body = self::bodyOf($response);

        self::assertStringContainsString('name="email"', $body);
        self::assertStringContainsString('name="password"', $body);
        self::assertStringContainsString('name="_token"', $body);
    }

    public function testTheLoginPageRedirectsUsersWhoAreAlreadySignedIn(): void
    {
        $this->actingAs(Factory::user('apprentice'));

        $this->assertRedirect($this->call('GET', '/login'), '/dashboard');
    }

    public function testTheLoginPageRepopulatesTheSubmittedEmail(): void
    {
        $_SESSION['_flash_old']['old_email'] = 'someone@example.test';

        self::assertStringContainsString('someone@example.test', self::bodyOf($this->call('GET', '/login')));
    }

    public function testValidCredentialsSignTheUserIn(): void
    {
        $id = Factory::user('trainer', ['email' => 'user@example.test']);

        $response = $this->post('/login', ['email' => 'user@example.test', 'password' => Factory::PASSWORD]);

        $this->assertRedirect($response, '/dashboard');
        self::assertSame($id, Auth::id());
        self::assertArrayHasKey('success', $_SESSION['_flash_new']);
    }

    public function testTheEmailIsTrimmedBeforeLookup(): void
    {
        Factory::user('tutor', ['email' => 'spaced@example.test']);

        $this->post('/login', ['email' => '  spaced@example.test  ', 'password' => Factory::PASSWORD]);

        self::assertTrue(Auth::check());
    }

    public function testInvalidCredentialsBounceBackToLoginWithoutSigningIn(): void
    {
        Factory::user('tutor', ['email' => 'user@example.test']);

        $response = $this->post('/login', ['email' => 'user@example.test', 'password' => 'wrong']);

        $this->assertRedirect($response, '/login');
        self::assertTrue(Auth::guest());
        self::assertSame(__('auth.invalid'), $_SESSION['_flash_new']['error']);
        self::assertSame('user@example.test', $_SESSION['_flash_new']['old_email']);
    }

    public function testAnEmptyEmailOrPasswordIsRejectedBeforeAnyLookup(): void
    {
        Factory::user('tutor', ['email' => 'user@example.test']);

        foreach ([['', Factory::PASSWORD], ['user@example.test', ''], ['   ', '   ']] as [$email, $password]) {
            $this->startCleanSession();

            $response = $this->post('/login', ['email' => $email, 'password' => $password]);

            $this->assertRedirect($response, '/login');
            self::assertSame(__('auth.fill_fields'), $_SESSION['_flash_new']['error']);
        }
    }

    public function testMissingFieldsAreTreatedAsEmpty(): void
    {
        $this->assertRedirect($this->post('/login'), '/login');
        self::assertTrue(Auth::guest());
    }

    public function testPostingLoginWhileAlreadySignedInJustRedirects(): void
    {
        $id = Factory::user('admin', ['email' => 'admin@example.test']);
        $other = Factory::user('apprentice', ['email' => 'other@example.test']);
        $this->actingAs($id);

        $response = $this->post('/login', ['email' => 'other@example.test', 'password' => Factory::PASSWORD]);

        $this->assertRedirect($response, '/dashboard');
        self::assertSame($id, Auth::id(), 'An authenticated session must not be swapped for another identity.');
        self::assertNotSame($other, Auth::id());
    }

    public function testLogoutClearsTheSessionAndRedirectsToLogin(): void
    {
        $this->actingAs(Factory::user('apprentice'));

        $response = $this->post('/logout');

        $this->assertRedirect($response, '/login');
        self::assertTrue(Auth::guest());
        self::assertSame(__('auth.logged_out'), $_SESSION['_flash_new']['info']);
    }

    public function testLogoutIsUnavailableToGuests(): void
    {
        $this->assertRedirect($this->post('/logout'), '/login');
    }

    public function testTheLoginFormNeverEchoesTheSubmittedPassword(): void
    {
        Factory::user('tutor', ['email' => 'user@example.test']);
        $secret = 'S3cret-Passphrase!';

        $this->post('/login', ['email' => 'user@example.test', 'password' => $secret]);

        $body = self::bodyOf($this->call('GET', '/login'));

        self::assertStringNotContainsString($secret, $body);
    }

    public function testDeactivatedAccountsCannotSignIn(): void
    {
        Factory::user('trainer', ['email' => 'off@example.test', 'is_active' => 0]);

        $this->post('/login', ['email' => 'off@example.test', 'password' => Factory::PASSWORD]);

        self::assertTrue(Auth::guest());
    }

    public function testAccountsWithoutAPasswordHashCannotSignIn(): void
    {
        Factory::user('apprentice', ['email' => 'invited@example.test', 'password' => null]);

        $this->post('/login', ['email' => 'invited@example.test', 'password' => 'anything']);

        self::assertTrue(Auth::guest());
    }

    public function testLoginUpdatesTheLastLoginTimestamp(): void
    {
        $id = Factory::user('admin', ['email' => 'admin@example.test']);

        $this->post('/login', ['email' => 'admin@example.test', 'password' => Factory::PASSWORD]);

        self::assertNotNull(Db::scalar('SELECT last_login_at FROM users WHERE id = ?', [$id]));
    }
}
