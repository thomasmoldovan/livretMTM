<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Core\Auth;
use App\Core\Db;
use App\Core\HttpException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class PrivilegeEscalationTest extends HttpTestCase
{
    /** @return array<string, array{string}> */
    public static function nonAdminRoleProvider(): array
    {
        return [
            'apprentice' => ['apprentice'],
            'tutor'      => ['tutor'],
            'trainer'    => ['trainer'],
        ];
    }

    #[DataProvider('nonAdminRoleProvider')]
    public function testANonAdminCannotPromoteThemselves(string $role): void
    {
        $id = Factory::user($role);
        $this->actingAs($id);

        try {
            $this->post('/admin/users/' . $id . '/edit', [
                'email'      => 'escalate@example.test',
                'first_name' => 'Es',
                'last_name'  => 'Calade',
                'role'       => 'admin',
                'is_active'  => '1',
            ]);
            self::fail('The admin route must be unreachable.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
        }

        self::assertSame($role, Db::scalar('SELECT role FROM users WHERE id = ?', [$id]));
    }

    #[DataProvider('nonAdminRoleProvider')]
    public function testTheRoleCannotBeChangedThroughTheSettingsForm(string $role): void
    {
        $id = Factory::user($role);
        $this->actingAs($id);

        $this->post('/settings', [
            'show_tooltips' => '1',
            'role'          => 'admin',
            'is_active'     => '1',
            'id'            => '1',
        ]);

        self::assertSame($role, Db::scalar('SELECT role FROM users WHERE id = ?', [$id]));
    }

    #[DataProvider('nonAdminRoleProvider')]
    public function testExtraFieldsInALivretSaveCannotTouchTheUsersTable(string $role): void
    {
        $livret = Factory::livret();
        $userId = $livret[$role . '_id'];
        $this->actingAs($userId);

        // Each role posts to a section it legitimately owns, with privilege
        // fields smuggled alongside the real payload.
        [$section, $payload] = match ($role) {
            'apprentice' => ['s4', ['part' => 'activities', 'ccp_no' => '1', 'rows' => []]],
            'tutor'      => ['s2', ['ratings' => [], 'moments' => []]],
            'trainer'    => ['s7', ['meetings' => []]],
        };

        $this->post('/livrets/' . $livret['id'] . '/' . $section, $payload + [
            'role'      => 'admin',
            'is_active' => '1',
            'id'        => '1',
        ]);

        self::assertSame($role, Db::scalar('SELECT role FROM users WHERE id = ?', [$userId]));
    }

    public function testAnAdminCannotDeactivateTheirOwnAccountFromTheEditForm(): void
    {
        $adminId = Factory::user('admin', ['email' => 'self@example.test']);
        $this->actingAs($adminId);

        $response = $this->post('/admin/users/' . $adminId . '/edit', [
            'email'      => 'self@example.test',
            'first_name' => 'Admin',
            'last_name'  => 'Principal',
            'role'       => 'admin',
            // is_active omitted == unchecked
        ]);

        $this->assertRedirect($response, '/admin/users/' . $adminId . '/edit');
        self::assertContains(__('admin.users.cannot_deactivate_self'), $_SESSION['_flash_new']['errors']);
        self::assertSame(1, (int) Db::scalar('SELECT is_active FROM users WHERE id = ?', [$adminId]));
    }

    public function testAnAdminCannotDeactivateThemselvesFromTheToggle(): void
    {
        $adminId = Factory::user('admin');
        $this->actingAs($adminId);

        $response = $this->post('/admin/users/' . $adminId . '/toggle-active');

        $this->assertRedirect($response, '/admin/users');
        self::assertSame(__('admin.users.cannot_deactivate_self'), $_SESSION['_flash_new']['error']);
        self::assertSame(1, (int) Db::scalar('SELECT is_active FROM users WHERE id = ?', [$adminId]));
    }

    public function testAnAdminCanStillDeactivateOtherAdmins(): void
    {
        $this->actingAs(Factory::user('admin'));
        $other = Factory::user('admin');

        $this->post('/admin/users/' . $other . '/toggle-active');

        self::assertSame(0, (int) Db::scalar('SELECT is_active FROM users WHERE id = ?', [$other]));
    }

    public function testARoleValueOutsideTheWhitelistIsRefused(): void
    {
        $this->actingAs(Factory::user('admin'));

        foreach (['superadmin', 'ADMIN', 'admin ', '', 'root'] as $role) {
            $this->startCleanSession();
            $this->resetStatics();
            $adminId = (int) Db::scalar("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
            $this->actingAs($adminId);

            $this->post('/admin/users', [
                'email'                 => 'role-probe@example.test',
                'first_name'            => 'Role',
                'last_name'             => 'Probe',
                'role'                  => $role,
                'password'              => 'a-long-enough-password',
                'password_confirmation' => 'a-long-enough-password',
                'is_active'             => '1',
            ]);

            self::assertSame(
                0,
                (int) Db::scalar('SELECT COUNT(*) FROM users WHERE email = ?', ['role-probe@example.test']),
                'Role "' . $role . '" must not be accepted.',
            );
        }
    }

    public function testTheSessionRoleIsAlwaysReReadFromTheDatabase(): void
    {
        $id = Factory::user('tutor');
        $this->actingAs($id);
        self::assertSame('tutor', Auth::role());

        // Forging a role in the session must have no effect.
        $_SESSION['role'] = 'admin';
        $_SESSION['auth_user_role'] = 'admin';
        $this->resetStatics();

        self::assertSame('tutor', Auth::role());
        $this->assertStatus(403, 'GET', '/admin/users');
    }

    public function testARoleChangeTakesEffectOnTheNextRequest(): void
    {
        $id = Factory::user('tutor');
        $this->actingAs($id);
        $this->assertStatus(403, 'GET', '/admin/users');

        Db::execute('UPDATE users SET role = ? WHERE id = ?', ['admin', $id]);
        $this->resetStatics();

        $this->assertOk($this->call('GET', '/admin/users'));
    }

    public function testALivretParticipantCannotReassignTheLivretToThemselves(): void
    {
        $livret  = Factory::livret();
        $outsider = Factory::user('tutor');
        $this->actingAs($outsider);

        try {
            $this->post('/admin/livrets/' . $livret['id'] . '/status', ['status' => 'archived']);
            self::fail('Expected a 403.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
        }

        self::assertSame(
            $livret['tutor_id'],
            (int) Db::scalar('SELECT tutor_user_id FROM livrets WHERE id = ?', [$livret['id']]),
        );
    }
}
