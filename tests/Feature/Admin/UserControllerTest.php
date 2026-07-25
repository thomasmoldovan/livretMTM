<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Core\Db;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class UserControllerTest extends HttpTestCase
{
    private int $adminId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminId = Factory::user('admin', ['email' => 'admin@example.test']);
        $this->actingAs($this->adminId);
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return $overrides + [
            'email'                 => 'new.user@example.test',
            'first_name'            => 'Nouvelle',
            'last_name'             => 'Personne',
            'role'                  => 'apprentice',
            'password'              => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'is_active'             => '1',
        ];
    }

    // ------------------------------------------------------------- index

    public function testTheUserListRenders(): void
    {
        Factory::user('tutor', ['first_name' => 'Listée', 'last_name' => 'Personne']);

        $response = $this->call('GET', '/admin/users');

        $this->assertOk($response);
        self::assertStringContainsString('Listée', self::bodyOf($response));
    }

    public function testTheUserListCanBeFilteredByRole(): void
    {
        Factory::user('tutor', ['first_name' => 'Zeta']);
        Factory::user('trainer', ['first_name' => 'Omega']);

        $body = self::bodyOf($this->call('GET', '/admin/users', [], ['role' => 'tutor']));

        self::assertStringContainsString('Zeta', $body);
        self::assertStringNotContainsString('Omega', $body);
    }

    public function testAnUnknownRoleFilterIsIgnoredRatherThanInjected(): void
    {
        Factory::user('tutor', ['first_name' => 'Zeta']);
        Factory::user('trainer', ['first_name' => 'Omega']);

        $body = self::bodyOf($this->call('GET', '/admin/users', [], ['role' => "tutor' OR '1'='1"]));

        self::assertStringContainsString('Zeta', $body);
        self::assertStringContainsString('Omega', $body);
    }

    // ------------------------------------------------------------ create

    public function testTheCreateFormRenders(): void
    {
        $this->assertOk($this->call('GET', '/admin/users/create'));
    }

    public function testAUserIsCreatedWithAHashedPassword(): void
    {
        $this->assertRedirect($this->post('/admin/users', $this->validPayload()), '/admin/users');

        $row = Db::fetch('SELECT * FROM users WHERE email = ?', ['new.user@example.test']);

        self::assertNotNull($row);
        self::assertSame('apprentice', $row['role']);
        self::assertSame(1, (int) $row['is_active']);
        self::assertNotSame('a-long-enough-password', $row['password_hash']);
        self::assertTrue(password_verify('a-long-enough-password', (string) $row['password_hash']));
    }

    public function testAnOmittedActiveCheckboxCreatesADeactivatedAccount(): void
    {
        $payload = $this->validPayload();
        unset($payload['is_active']);

        $this->post('/admin/users', $payload);

        self::assertSame(0, (int) Db::scalar('SELECT is_active FROM users WHERE email = ?', ['new.user@example.test']));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidUserProvider(): array
    {
        return [
            'missing email'     => [['email' => ''], 'admin.users.invalid_email'],
            'malformed email'   => [['email' => 'not-an-email'], 'admin.users.invalid_email'],
            'missing firstname' => [['first_name' => ''], 'admin.users.missing_name'],
            'missing lastname'  => [['last_name' => ''], 'admin.users.missing_name'],
            'unknown role'      => [['role' => 'superadmin'], 'admin.users.invalid_role'],
            'empty role'        => [['role' => ''], 'admin.users.invalid_role'],
            'no password'       => [['password' => '', 'password_confirmation' => ''], 'admin.users.password_required'],
            'short password'    => [['password' => 'short', 'password_confirmation' => 'short'], 'admin.users.password_too_short'],
            'mismatch'          => [['password_confirmation' => 'something-else'], 'admin.users.password_mismatch'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidUserProvider')]
    public function testInvalidInputIsRejectedWithAMessage(array $overrides, string $messageKey): void
    {
        $response = $this->post('/admin/users', $this->validPayload($overrides));

        $this->assertRedirect($response, '/admin/users/create');
        self::assertContains(__($messageKey), $_SESSION['_flash_new']['errors']);
        self::assertSame(0, (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['new.user@example.test']));
    }

    public function testADuplicateEmailIsRejected(): void
    {
        Factory::user('tutor', ['email' => 'taken@example.test']);

        $response = $this->post('/admin/users', $this->validPayload(['email' => 'taken@example.test']));

        $this->assertRedirect($response, '/admin/users/create');
        self::assertContains(__('admin.users.email_taken'), $_SESSION['_flash_new']['errors']);
    }

    public function testRejectedInputIsFlashedBackWithoutThePassword(): void
    {
        $this->post('/admin/users', $this->validPayload(['role' => 'nope']));

        $old = $_SESSION['_flash_new']['old'];

        self::assertSame('new.user@example.test', $old['email']);
        self::assertArrayHasKey('password', $old);
        // The create form must not re-render the password back into the HTML.
        $_SESSION['_flash_old'] = $_SESSION['_flash_new'];
        $body = self::bodyOf($this->call('GET', '/admin/users/create'));
        self::assertStringNotContainsString('a-long-enough-password', $body);
    }

    // -------------------------------------------------------------- edit

    public function testTheEditFormRendersForAnExistingUser(): void
    {
        $id = Factory::user('tutor', ['first_name' => 'Modifiable']);

        $response = $this->call('GET', '/admin/users/' . $id . '/edit');

        $this->assertOk($response);
        self::assertStringContainsString('Modifiable', self::bodyOf($response));
    }

    public function testEditingAnUnknownUserIs404(): void
    {
        $this->assertStatus(404, 'GET', '/admin/users/999999/edit');
    }

    public function testAUserIsUpdatedWithoutTouchingThePasswordWhenItIsBlank(): void
    {
        $id = Factory::user('tutor', ['email' => 'before@example.test']);
        $hashBefore = Db::scalar('SELECT password_hash FROM users WHERE id = ?', [$id]);

        $response = $this->post('/admin/users/' . $id . '/edit', $this->validPayload([
            'email'                 => 'after@example.test',
            'role'                  => 'trainer',
            'password'              => '',
            'password_confirmation' => '',
        ]));

        $this->assertRedirect($response, '/admin/users');

        $row = Db::fetch('SELECT email, role, password_hash FROM users WHERE id = ?', [$id]);

        self::assertSame('after@example.test', $row['email']);
        self::assertSame('trainer', $row['role']);
        self::assertSame($hashBefore, $row['password_hash']);
    }

    public function testAUserPasswordCanBeReplaced(): void
    {
        $id = Factory::user('tutor');
        $hashBefore = Db::scalar('SELECT password_hash FROM users WHERE id = ?', [$id]);

        $this->post('/admin/users/' . $id . '/edit', $this->validPayload([
            'email'                 => 'kept@example.test',
            'password'              => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]));

        $hashAfter = (string) Db::scalar('SELECT password_hash FROM users WHERE id = ?', [$id]);

        self::assertNotSame($hashBefore, $hashAfter);
        self::assertTrue(password_verify('brand-new-password', $hashAfter));
    }

    public function testAUserKeepsTheirOwnEmailOnEdit(): void
    {
        $id = Factory::user('tutor', ['email' => 'same@example.test']);

        $response = $this->post('/admin/users/' . $id . '/edit', $this->validPayload([
            'email'                 => 'same@example.test',
            'password'              => '',
            'password_confirmation' => '',
        ]));

        $this->assertRedirect($response, '/admin/users');
    }

    public function testAnEmailAlreadyUsedByAnotherAccountIsRejectedOnEdit(): void
    {
        Factory::user('tutor', ['email' => 'taken@example.test']);
        $id = Factory::user('tutor', ['email' => 'mine@example.test']);

        $response = $this->post('/admin/users/' . $id . '/edit', $this->validPayload([
            'email'                 => 'taken@example.test',
            'password'              => '',
            'password_confirmation' => '',
        ]));

        $this->assertRedirect($response, '/admin/users/' . $id . '/edit');
        self::assertContains(__('admin.users.email_taken'), $_SESSION['_flash_new']['errors']);
    }

    public function testUpdatingAnUnknownUserIs404(): void
    {
        $this->assertStatus(404, 'POST', '/admin/users/999999/edit', [
            '_token' => $this->csrfToken(),
        ] + $this->validPayload());
    }

    // ---------------------------------------------------- toggle active

    public function testTheActiveFlagCanBeToggledBothWays(): void
    {
        $id = Factory::user('tutor');

        $this->assertRedirect($this->post('/admin/users/' . $id . '/toggle-active'), '/admin/users');
        self::assertSame(0, (int) Db::scalar('SELECT is_active FROM users WHERE id = ?', [$id]));

        $this->post('/admin/users/' . $id . '/toggle-active');
        self::assertSame(1, (int) Db::scalar('SELECT is_active FROM users WHERE id = ?', [$id]));
    }

    public function testTogglingAnUnknownUserIs404(): void
    {
        $this->assertStatus(404, 'POST', '/admin/users/999999/toggle-active', ['_token' => $this->csrfToken()]);
    }
}
