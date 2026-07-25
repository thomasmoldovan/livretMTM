<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Core\Db;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class PromotionControllerTest extends HttpTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Factory::user('admin'));
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return $overrides + [
            'label'      => 'MEM 2026',
            'year'       => '2026',
            'start_date' => '2026-09-01',
            'end_date'   => '2027-06-30',
        ];
    }

    public function testTheListRenders(): void
    {
        Factory::promotion(['label' => 'Promo Listée']);

        $response = $this->call('GET', '/admin/promotions');

        $this->assertOk($response);
        self::assertStringContainsString('Promo Listée', self::bodyOf($response));
    }

    public function testTheCreateFormRenders(): void
    {
        $this->assertOk($this->call('GET', '/admin/promotions/create'));
    }

    public function testAPromotionIsCreated(): void
    {
        $this->assertRedirect($this->post('/admin/promotions', $this->validPayload()), '/admin/promotions');

        $row = Db::fetch('SELECT * FROM promotions WHERE label = ?', ['MEM 2026']);

        self::assertNotNull($row);
        self::assertSame(2026, (int) $row['year']);
        self::assertSame('2026-09-01', $row['start_date']);
        self::assertSame('active', $row['status']);
    }

    public function testBlankDatesAreStoredAsNull(): void
    {
        $this->post('/admin/promotions', $this->validPayload(['start_date' => '', 'end_date' => '']));

        $row = Db::fetch('SELECT * FROM promotions WHERE label = ?', ['MEM 2026']);

        self::assertNull($row['start_date']);
        self::assertNull($row['end_date']);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidPromotionProvider(): array
    {
        return [
            'missing label'    => [['label' => '   '], 'admin.promotions.missing_label'],
            'non numeric year' => [['year' => 'deux-mille'], 'admin.promotions.invalid_year'],
            'year too early'   => [['year' => '1999'], 'admin.promotions.invalid_year'],
            'year too late'    => [['year' => '2101'], 'admin.promotions.invalid_year'],
            'bad start date'   => [['start_date' => '01/09/2026'], 'admin.promotions.invalid_date'],
            'bad end date'     => [['end_date' => '2026-13-01'], 'admin.promotions.invalid_date'],
        ];
    }

    #[DataProvider('invalidPromotionProvider')]
    public function testInvalidInputIsRejected(array $overrides, string $messageKey): void
    {
        $response = $this->post('/admin/promotions', $this->validPayload($overrides));

        $this->assertRedirect($response, '/admin/promotions/create');
        self::assertContains(__($messageKey), $_SESSION['_flash_new']['errors']);
        self::assertSame(0, (int) Db::scalar('SELECT COUNT(*) FROM promotions'));
    }

    public function testTheEditFormRenders(): void
    {
        $id = Factory::promotion(['label' => 'À modifier']);

        $response = $this->call('GET', '/admin/promotions/' . $id . '/edit');

        $this->assertOk($response);
        self::assertStringContainsString('À modifier', self::bodyOf($response));
    }

    public function testEditingAnUnknownPromotionIs404(): void
    {
        $this->assertStatus(404, 'GET', '/admin/promotions/999999/edit');
    }

    public function testAPromotionIsUpdated(): void
    {
        $id = Factory::promotion(['label' => 'Avant']);

        $response = $this->post('/admin/promotions/' . $id . '/edit', $this->validPayload(['label' => 'Après']));

        $this->assertRedirect($response, '/admin/promotions');
        self::assertSame('Après', Db::scalar('SELECT label FROM promotions WHERE id = ?', [$id]));
    }

    public function testAnInvalidUpdateBouncesBackToTheEditForm(): void
    {
        $id = Factory::promotion(['label' => 'Inchangée']);

        $response = $this->post('/admin/promotions/' . $id . '/edit', $this->validPayload(['label' => '']));

        $this->assertRedirect($response, '/admin/promotions/' . $id . '/edit');
        self::assertSame('Inchangée', Db::scalar('SELECT label FROM promotions WHERE id = ?', [$id]));
    }

    public function testUpdatingAnUnknownPromotionIs404(): void
    {
        $this->assertStatus(404, 'POST', '/admin/promotions/999999/edit', [
            '_token' => $this->csrfToken(),
        ] + $this->validPayload());
    }

    public function testTheStatusTogglesBothWays(): void
    {
        $id = Factory::promotion();

        $this->assertRedirect($this->post('/admin/promotions/' . $id . '/status'), '/admin/promotions');
        self::assertSame('archived', Db::scalar('SELECT status FROM promotions WHERE id = ?', [$id]));

        $this->post('/admin/promotions/' . $id . '/status');
        self::assertSame('active', Db::scalar('SELECT status FROM promotions WHERE id = ?', [$id]));
    }

    public function testTogglingAnUnknownPromotionIs404(): void
    {
        $this->assertStatus(404, 'POST', '/admin/promotions/999999/status', ['_token' => $this->csrfToken()]);
    }
}
