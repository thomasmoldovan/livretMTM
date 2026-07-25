<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Db;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class DashboardAndSettingsTest extends HttpTestCase
{
    // ------------------------------------------------------------- home

    public function testTheRootRouteSendsGuestsToLogin(): void
    {
        $this->assertRedirect($this->call('GET', '/'), '/login');
    }

    public function testTheRootRouteSendsAuthenticatedUsersToTheDashboard(): void
    {
        $this->actingAs(Factory::user('tutor'));

        $this->assertRedirect($this->call('GET', '/'), '/dashboard');
    }

    // -------------------------------------------------------- dashboard

    public function testTheApprenticeSeesOnlyTheirOwnLivret(): void
    {
        $mine = Factory::livret(['promotion_id' => Factory::promotion(['label' => 'Promo-Mienne'])]);
        Factory::livret(['promotion_id' => Factory::promotion(['label' => 'Promo-Tierce'])]);

        $this->actingAs($mine['apprentice_id']);

        $body = self::bodyOf($this->call('GET', '/dashboard'));

        self::assertStringContainsString('Promo-Mienne', $body);
        self::assertStringNotContainsString('Promo-Tierce', $body);
    }

    public function testTheTutorSeesEveryAssignedLivret(): void
    {
        $first = Factory::livret(['promotion_id' => Factory::promotion(['label' => 'Promo-Alpha'])]);
        Factory::livret([
            'tutor_id'     => $first['tutor_id'],
            'promotion_id' => Factory::promotion(['label' => 'Promo-Beta']),
        ]);
        Factory::livret(['promotion_id' => Factory::promotion(['label' => 'Promo-Gamma'])]);

        $this->actingAs($first['tutor_id']);

        $body = self::bodyOf($this->call('GET', '/dashboard'));

        self::assertStringContainsString('Promo-Alpha', $body);
        self::assertStringContainsString('Promo-Beta', $body);
        self::assertStringNotContainsString('Promo-Gamma', $body);
    }

    public function testTheTrainerSeesEveryAssignedLivret(): void
    {
        $livret = Factory::livret(['promotion_id' => Factory::promotion(['label' => 'Promo-Delta'])]);
        Factory::livret(['promotion_id' => Factory::promotion(['label' => 'Promo-Epsilon'])]);

        $this->actingAs($livret['trainer_id']);

        $body = self::bodyOf($this->call('GET', '/dashboard'));

        self::assertStringContainsString('Promo-Delta', $body);
        self::assertStringNotContainsString('Promo-Epsilon', $body);
    }

    public function testTheAdminSeesCountersInsteadOfALivretList(): void
    {
        Factory::livret();
        Factory::livret();
        Factory::promotion(['status' => 'archived']);

        $this->actingAs(Factory::user('admin'));

        $response = $this->call('GET', '/dashboard');

        $this->assertOk($response);
        self::assertStringContainsString('2', self::bodyOf($response));
    }

    public function testTheDashboardIsClosedToGuests(): void
    {
        $this->assertRedirect($this->call('GET', '/dashboard'), '/login');
    }

    // --------------------------------------------------------- settings

    public function testTheSettingsPageShowsTheCurrentTooltipPreference(): void
    {
        $this->actingAs(Factory::user('apprentice'));

        $response = $this->call('GET', '/settings');

        $this->assertOk($response);
        self::assertStringContainsString('name="show_tooltips"', self::bodyOf($response));
        self::assertStringContainsString('checked', self::bodyOf($response));
    }

    public function testTooltipsCanBeTurnedOffAndBackOn(): void
    {
        $id = Factory::user('tutor');
        $this->actingAs($id);

        $this->assertRedirect($this->post('/settings'), '/settings');
        self::assertSame(0, (int) Db::scalar('SELECT show_tooltips FROM users WHERE id = ?', [$id]));

        $this->assertRedirect($this->post('/settings', ['show_tooltips' => '1']), '/settings');
        self::assertSame(1, (int) Db::scalar('SELECT show_tooltips FROM users WHERE id = ?', [$id]));
    }

    public function testTheSettingsUpdateOnlyTouchesTheCurrentUser(): void
    {
        $me    = Factory::user('tutor');
        $other = Factory::user('tutor');
        $this->actingAs($me);

        $this->post('/settings');

        self::assertSame(0, (int) Db::scalar('SELECT show_tooltips FROM users WHERE id = ?', [$me]));
        self::assertSame(1, (int) Db::scalar('SELECT show_tooltips FROM users WHERE id = ?', [$other]));
    }

    public function testSettingsAreClosedToGuests(): void
    {
        $this->assertRedirect($this->call('GET', '/settings'), '/login');
        $this->assertRedirect($this->post('/settings'), '/login');
    }
}
