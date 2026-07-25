<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Auth;
use App\Core\Db;
use Tests\Support\Factory;
use Tests\Support\TestCase;

final class AuthTest extends TestCase
{
    public function testAttemptSucceedsWithValidCredentials(): void
    {
        $id = Factory::user('admin', ['email' => 'ok@example.test']);

        self::assertTrue(Auth::attempt('ok@example.test', Factory::PASSWORD));
        self::assertSame($id, Auth::id());
    }

    public function testAttemptFailsOnAWrongPassword(): void
    {
        Factory::user('admin', ['email' => 'ok@example.test']);

        self::assertFalse(Auth::attempt('ok@example.test', 'not-the-password'));
        self::assertNull(Auth::id());
    }

    public function testAttemptFailsForAnUnknownEmail(): void
    {
        self::assertFalse(Auth::attempt('ghost@example.test', Factory::PASSWORD));
        self::assertTrue(Auth::guest());
    }

    public function testAttemptFailsForADeactivatedAccount(): void
    {
        Factory::user('tutor', ['email' => 'off@example.test', 'is_active' => 0]);

        self::assertFalse(Auth::attempt('off@example.test', Factory::PASSWORD));
    }

    public function testAttemptFailsWhenNoPasswordHasBeenSetYet(): void
    {
        Factory::user('apprentice', ['email' => 'invited@example.test', 'password' => null]);

        self::assertFalse(Auth::attempt('invited@example.test', ''));
        self::assertFalse(Auth::attempt('invited@example.test', 'anything'));
    }

    public function testAttemptStampsTheLastLogin(): void
    {
        $id = Factory::user('trainer', ['email' => 'stamp@example.test']);

        self::assertNull(Db::scalar('SELECT last_login_at FROM users WHERE id = ?', [$id]));

        Auth::attempt('stamp@example.test', Factory::PASSWORD);

        self::assertNotNull(Db::scalar('SELECT last_login_at FROM users WHERE id = ?', [$id]));
    }

    public function testEstablishRegeneratesTheSessionId(): void
    {
        $id = Factory::user('admin');
        $before = session_id();

        Auth::establish($id);

        self::assertNotSame($before, session_id(), 'Login must rotate the session id.');
        self::assertSame($id, Auth::id());
    }

    public function testUserExposesSafeColumnsOnly(): void
    {
        $id = Factory::user('tutor', ['email' => 'safe@example.test']);
        $this->actingAs($id);

        $user = Auth::user();

        self::assertNotNull($user);
        self::assertArrayNotHasKey('password_hash', $user);
        self::assertSame('safe@example.test', $user['email']);
        self::assertSame('tutor', $user['role']);
    }

    public function testUserIsResolvedOncePerRequest(): void
    {
        $id = Factory::user('tutor', ['first_name' => 'Before']);
        $this->actingAs($id);

        self::assertSame('Before', Auth::user()['first_name']);

        Db::execute('UPDATE users SET first_name = ? WHERE id = ?', ['After', $id]);

        self::assertSame('Before', Auth::user()['first_name'], 'The user must be cached per request.');
    }

    public function testUserIsNullForAGuest(): void
    {
        self::assertNull(Auth::user());
        self::assertNull(Auth::id());
        self::assertNull(Auth::role());
        self::assertSame('', Auth::fullName());
        self::assertFalse(Auth::check());
        self::assertTrue(Auth::guest());
    }

    public function testUserIsNullWhenTheAccountIsDeactivatedMidSession(): void
    {
        $id = Factory::user('apprentice');
        $this->actingAs($id);
        self::assertTrue(Auth::check());

        Db::execute('UPDATE users SET is_active = 0 WHERE id = ?', [$id]);
        $this->resetStatics();

        self::assertNull(Auth::user(), 'A deactivated account must lose its session identity.');
        self::assertTrue(Auth::guest());
    }

    public function testUserIsNullWhenTheAccountHasBeenDeleted(): void
    {
        $id = Factory::user('apprentice');
        $this->actingAs($id);

        Db::execute('DELETE FROM users WHERE id = ?', [$id]);
        $this->resetStatics();

        self::assertNull(Auth::user());
    }

    public function testANumericStringSessionIdIsAccepted(): void
    {
        $id = Factory::user('admin');
        $_SESSION['auth_user_id'] = (string) $id;

        self::assertSame($id, Auth::id());
    }

    public function testANonNumericSessionIdIsIgnored(): void
    {
        Factory::user('admin');
        $_SESSION['auth_user_id'] = '1 OR 1=1';

        self::assertNull(Auth::user());
    }

    public function testAnArraySessionIdIsIgnored(): void
    {
        $_SESSION['auth_user_id'] = ['nope'];

        self::assertNull(Auth::user());
    }

    public function testLogoutClearsTheIdentityAndRotatesTheSession(): void
    {
        $id = Factory::user('admin');
        $this->actingAs($id);
        $before = session_id();

        Auth::logout();

        self::assertTrue(Auth::guest());
        self::assertArrayNotHasKey('auth_user_id', $_SESSION);
        self::assertNotSame($before, session_id());
    }

    public function testHasRoleMatchesExactlyOneOfTheGivenRoles(): void
    {
        $this->actingAs(Factory::user('trainer'));

        self::assertTrue(Auth::hasRole('trainer'));
        self::assertTrue(Auth::hasRole('admin', 'trainer'));
        self::assertFalse(Auth::hasRole('admin'));
        self::assertFalse(Auth::hasRole());
    }

    public function testHasRoleIsFalseForGuests(): void
    {
        self::assertFalse(Auth::hasRole('admin', 'tutor', 'trainer', 'apprentice'));
    }

    public function testFullNameJoinsFirstAndLastName(): void
    {
        $this->actingAs(Factory::user('tutor', ['first_name' => 'Marie', 'last_name' => 'Durand']));

        self::assertSame('Marie Durand', Auth::fullName());
    }
}
