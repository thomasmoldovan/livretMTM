<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Core\Db;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

final class LivretControllerTest extends HttpTestCase
{
    private int $promotionId;
    private int $apprenticeId;
    private int $tutorId;
    private int $trainerId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Factory::user('admin'));

        $this->promotionId  = Factory::promotion();
        $this->apprenticeId = Factory::user('apprentice');
        $this->tutorId      = Factory::user('tutor');
        $this->trainerId    = Factory::user('trainer');
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return $overrides + [
            'promotion_id'  => (string) $this->promotionId,
            'apprentice_id' => (string) $this->apprenticeId,
            'tutor_id'      => (string) $this->tutorId,
            'trainer_id'    => (string) $this->trainerId,
            'company_name'  => 'ACME SA',
            'contract_type' => 'Apprentissage',
        ];
    }

    public function testTheListRenders(): void
    {
        Factory::livret();

        $this->assertOk($this->call('GET', '/admin/livrets'));
    }

    public function testTheCreateFormRenders(): void
    {
        $this->assertOk($this->call('GET', '/admin/livrets/create'));
    }

    public function testALivretIsCreatedInDraft(): void
    {
        $this->assertRedirect($this->post('/admin/livrets', $this->validPayload()), '/admin/livrets');

        $row = Db::fetch('SELECT * FROM livrets WHERE apprentice_user_id = ?', [$this->apprenticeId]);

        self::assertNotNull($row);
        self::assertSame('draft', $row['status']);
        self::assertSame('ACME SA', $row['company_name']);
        self::assertSame($this->tutorId, (int) $row['tutor_user_id']);
    }

    public function testBlankCompanyFieldsAreStoredAsNull(): void
    {
        $this->post('/admin/livrets', $this->validPayload(['company_name' => '', 'contract_type' => '']));

        $row = Db::fetch('SELECT * FROM livrets WHERE apprentice_user_id = ?', [$this->apprenticeId]);

        self::assertNull($row['company_name']);
        self::assertNull($row['contract_type']);
    }

    /** @return array<string, array{string, string}> */
    public static function invalidAssignmentProvider(): array
    {
        return [
            'promotion'  => ['promotion_id', 'admin.livrets.invalid_promotion'],
            'apprentice' => ['apprentice_id', 'admin.livrets.invalid_apprentice'],
            'tutor'      => ['tutor_id', 'admin.livrets.invalid_tutor'],
            'trainer'    => ['trainer_id', 'admin.livrets.invalid_trainer'],
        ];
    }

    #[DataProvider('invalidAssignmentProvider')]
    public function testAnUnknownParticipantIsRejected(string $field, string $messageKey): void
    {
        $response = $this->post('/admin/livrets', $this->validPayload([$field => '999999']));

        $this->assertRedirect($response, '/admin/livrets/create');
        self::assertContains(__($messageKey), $_SESSION['_flash_new']['errors']);
        self::assertSame(0, (int) Db::scalar('SELECT COUNT(*) FROM livrets'));
    }

    #[DataProvider('invalidAssignmentProvider')]
    public function testANonNumericIdIsRejected(string $field, string $messageKey): void
    {
        $response = $this->post('/admin/livrets', $this->validPayload([$field => "1 OR 1=1"]));

        $this->assertRedirect($response, '/admin/livrets/create');
        self::assertContains(__($messageKey), $_SESSION['_flash_new']['errors']);
    }

    public function testAParticipantMustHoldTheMatchingRole(): void
    {
        $response = $this->post('/admin/livrets', $this->validPayload([
            'tutor_id' => (string) $this->trainerId,
        ]));

        $this->assertRedirect($response, '/admin/livrets/create');
        self::assertContains(__('admin.livrets.invalid_tutor'), $_SESSION['_flash_new']['errors']);
    }

    public function testADeactivatedParticipantIsRejected(): void
    {
        Db::execute('UPDATE users SET is_active = 0 WHERE id = ?', [$this->tutorId]);

        $response = $this->post('/admin/livrets', $this->validPayload());

        $this->assertRedirect($response, '/admin/livrets/create');
        self::assertContains(__('admin.livrets.invalid_tutor'), $_SESSION['_flash_new']['errors']);
    }

    public function testAnArchivedPromotionIsRejected(): void
    {
        $archived = Factory::promotion(['status' => 'archived']);

        $response = $this->post('/admin/livrets', $this->validPayload(['promotion_id' => (string) $archived]));

        $this->assertRedirect($response, '/admin/livrets/create');
        self::assertContains(__('admin.livrets.invalid_promotion'), $_SESSION['_flash_new']['errors']);
    }

    public function testAnApprenticeCanOnlyHoldOneLivret(): void
    {
        $this->post('/admin/livrets', $this->validPayload());
        self::assertSame(1, (int) Db::scalar('SELECT COUNT(*) FROM livrets'));

        $response = $this->post('/admin/livrets', $this->validPayload());

        $this->assertRedirect($response, '/admin/livrets/create');
        self::assertContains(__('admin.livrets.invalid_apprentice'), $_SESSION['_flash_new']['errors']);
        self::assertSame(1, (int) Db::scalar('SELECT COUNT(*) FROM livrets'));
    }

    public function testTheCreateFormHidesApprenticesWhoAlreadyHaveALivret(): void
    {
        $livret = Factory::livret();

        $body = self::bodyOf($this->call('GET', '/admin/livrets/create'));

        self::assertStringNotContainsString(
            'value="' . $livret['apprentice_id'] . '"',
            $body,
        );
    }

    public function testTheDetailPageRenders(): void
    {
        $livret = Factory::livret();

        $this->assertOk($this->call('GET', '/admin/livrets/' . $livret['id']));
    }

    public function testAnUnknownLivretIs404(): void
    {
        $this->assertStatus(404, 'GET', '/admin/livrets/999999');
    }

    /** @return array<string, array{string, ?string}> */
    public static function statusProvider(): array
    {
        return [
            'draft'       => ['draft', null],
            'in progress' => ['in_progress', null],
            'completed'   => ['completed', 'completed_at'],
            'archived'    => ['archived', 'archived_at'],
        ];
    }

    #[DataProvider('statusProvider')]
    public function testTheStatusIsUpdatedAndStamped(string $status, ?string $timestampColumn): void
    {
        $livret = Factory::livret(['status' => 'draft']);

        $response = $this->post('/admin/livrets/' . $livret['id'] . '/status', ['status' => $status]);

        $this->assertRedirect($response, '/admin/livrets/' . $livret['id']);

        $row = Db::fetch('SELECT * FROM livrets WHERE id = ?', [$livret['id']]);

        self::assertSame($status, $row['status']);

        if ($timestampColumn !== null) {
            self::assertNotNull($row[$timestampColumn]);
        }
    }

    public function testAnUnknownStatusIsRejected(): void
    {
        $livret = Factory::livret(['status' => 'draft']);

        $response = $this->post('/admin/livrets/' . $livret['id'] . '/status', ['status' => 'deleted']);

        $this->assertRedirect($response, '/admin/livrets/' . $livret['id']);
        self::assertSame(__('admin.livrets.invalid_status'), $_SESSION['_flash_new']['error']);
        self::assertSame('draft', Db::scalar('SELECT status FROM livrets WHERE id = ?', [$livret['id']]));
    }

    public function testAStatusValueCannotSmuggleSqlIntoTheUpdate(): void
    {
        $livret = Factory::livret(['status' => 'draft']);

        $response = $this->post('/admin/livrets/' . $livret['id'] . '/status', [
            'status' => "draft', company_name = 'pwned",
        ]);

        $this->assertRedirect($response, '/admin/livrets/' . $livret['id']);

        $row = Db::fetch('SELECT status, company_name FROM livrets WHERE id = ?', [$livret['id']]);

        self::assertSame('draft', $row['status']);
        self::assertSame('ACME SA', $row['company_name']);
    }

    public function testUpdatingTheStatusOfAnUnknownLivretIs404(): void
    {
        $this->assertStatus(404, 'POST', '/admin/livrets/999999/status', [
            '_token' => $this->csrfToken(),
            'status' => 'draft',
        ]);
    }
}
