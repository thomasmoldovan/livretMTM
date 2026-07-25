<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Auth;
use App\Core\Db;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class PasswordSecurityTest extends HttpTestCase
{
    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'email'                 => 'pwd@example.test',
            'first_name'            => 'Test',
            'last_name'             => 'Utilisateur',
            'role'                  => 'apprentice',
            'password'              => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'is_active'             => '1',
        ];
    }

    public function testPasswordsAreStoredAsAModernHashNeverInPlainText(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/users', $this->payload());

        $hash = (string) Db::scalar('SELECT password_hash FROM users WHERE email = ?', ['pwd@example.test']);

        self::assertNotSame('a-long-enough-password', $hash);
        self::assertStringNotContainsString('a-long-enough-password', $hash);
        self::assertTrue(password_verify('a-long-enough-password', $hash));

        $info = password_get_info($hash);
        self::assertNotSame(PASSWORD_DEFAULT === null ? '' : 'unknown', $info['algoName']);
        self::assertNotSame('unknown', $info['algoName'], 'The hash must come from password_hash().');
    }

    public function testTwoUsersWithTheSamePasswordGetDifferentHashes(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/users', $this->payload(['email' => 'one@example.test']));
        $this->post('/admin/users', $this->payload(['email' => 'two@example.test']));

        self::assertNotSame(
            Db::scalar('SELECT password_hash FROM users WHERE email = ?', ['one@example.test']),
            Db::scalar('SELECT password_hash FROM users WHERE email = ?', ['two@example.test']),
            'Each hash must carry its own salt.',
        );
    }

    #[DataProvider('weakPasswordProvider')]
    public function testShortPasswordsAreRejected(string $password): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/users', $this->payload([
            'password'              => $password,
            'password_confirmation' => $password,
        ]));

        self::assertSame(0, (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['pwd@example.test']));
    }

    /** @return array<string, array{string}> */
    public static function weakPasswordProvider(): array
    {
        return [
            'one character'   => ['a'],
            'seven ascii'     => ['1234567'],
            'seven accented'  => ['éèàùçâê'],
        ];
    }

    public function testEightCharactersIsTheAcceptedMinimum(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/users', $this->payload([
            'password'              => '12345678',
            'password_confirmation' => '12345678',
        ]));

        self::assertSame(1, (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['pwd@example.test']));
    }

    public function testTheLengthCheckCountsCharactersNotBytes(): void
    {
        $this->actingAs(Factory::user('admin'));

        // 8 multi-byte characters: 16 bytes, but only 8 characters.
        $password = 'éèàùçâêî';

        $this->post('/admin/users', $this->payload([
            'password'              => $password,
            'password_confirmation' => $password,
        ]));

        self::assertSame(1, (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['pwd@example.test']));
    }

    public function testAMismatchedConfirmationIsRejected(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->post('/admin/users', $this->payload(['password_confirmation' => 'a-long-enough-passworD']));

        self::assertSame(0, (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['pwd@example.test']));
    }

    public function testThePasswordHashIsNeverExposedByTheAuthenticatedUserRecord(): void
    {
        $this->actingAs(Factory::user('admin'));

        self::assertArrayNotHasKey('password_hash', Auth::user());
    }

    public function testNoPageEverRendersAPasswordHash(): void
    {
        $adminId = Factory::user('admin');
        $this->actingAs($adminId);

        $userId = Factory::user('tutor');
        $hash   = (string) Db::scalar('SELECT password_hash FROM users WHERE id = ?', [$userId]);

        foreach ([
            '/dashboard',
            '/settings',
            '/admin/users',
            '/admin/users/' . $userId . '/edit',
        ] as $page) {
            self::assertStringNotContainsString($hash, self::bodyOf($this->call('GET', $page)), $page);
        }
    }

    public function testAWrongPasswordIsIndistinguishableFromAnUnknownAccount(): void
    {
        Factory::user('tutor', ['email' => 'known@example.test']);

        $this->post('/login', ['email' => 'known@example.test', 'password' => 'wrong']);
        $knownMessage = $_SESSION['_flash_new']['error'];

        $this->startCleanSession();

        $this->post('/login', ['email' => 'unknown@example.test', 'password' => 'wrong']);
        $unknownMessage = $_SESSION['_flash_new']['error'];

        self::assertSame(
            $knownMessage,
            $unknownMessage,
            'The login error must not reveal whether an account exists.',
        );
    }

    public function testAnInactiveAccountGetsTheSameMessageAsABadPassword(): void
    {
        Factory::user('tutor', ['email' => 'inactive@example.test', 'is_active' => 0]);

        $this->post('/login', ['email' => 'inactive@example.test', 'password' => Factory::PASSWORD]);

        self::assertSame(__('auth.invalid'), $_SESSION['_flash_new']['error']);
    }

    public function testAnAccountWithoutAPasswordCannotBeSignedIntoWithAnEmptyOne(): void
    {
        Factory::user('apprentice', ['email' => 'invited@example.test', 'password' => null]);

        foreach (['', ' ', '0', 'null'] as $attempt) {
            $this->startCleanSession();
            $this->resetStatics();

            $this->post('/login', ['email' => 'invited@example.test', 'password' => $attempt]);

            self::assertTrue(Auth::guest(), 'An account awaiting its invite must stay unusable.');
        }
    }

    public function testChangingAPasswordInvalidatesTheOldOne(): void
    {
        $adminId = Factory::user('admin');
        $this->actingAs($adminId);

        $userId = Factory::user('tutor', ['email' => 'rotate@example.test']);

        $this->post('/admin/users/' . $userId . '/edit', $this->payload([
            'email'                 => 'rotate@example.test',
            'role'                  => 'tutor',
            'password'              => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]));

        $this->startCleanSession();
        $this->resetStatics();

        self::assertFalse(Auth::attempt('rotate@example.test', Factory::PASSWORD));
        self::assertTrue(Auth::attempt('rotate@example.test', 'brand-new-password'));
    }
}
