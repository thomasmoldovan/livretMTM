<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\LivretController;
use App\Core\Db;
use App\Repositories\BehaviorRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\CcpEvalRepository;
use App\Repositories\CompanyActivityRepository;
use App\Repositories\CompetencyLogRepository;
use App\Repositories\DossierRepository;
use App\Repositories\FinalEvalRepository;
use App\Repositories\ReviewMeetingRepository;
use App\Repositories\TransversalRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

/**
 * Section browsing and saving for the three linked roles.
 */
final class LivretSectionsTest extends HttpTestCase
{
    /** @var array{id: int, promotion_id: int, apprentice_id: int, tutor_id: int, trainer_id: int} */
    private array $livret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->livret = Factory::livret();
    }

    private function path(string $key = ''): string
    {
        return '/livrets/' . $this->livret['id'] . ($key === '' ? '' : '/' . $key);
    }

    private function competencyId(int $moduleNo = 1): int
    {
        foreach (CatalogRepository::competencies() as $competency) {
            if ((int) $competency['module_no'] === $moduleNo) {
                return (int) $competency['id'];
            }
        }

        self::fail('Missing seeded competency M' . $moduleNo);
    }

    // --------------------------------------------------------- overview

    public function testTheOverviewListsEverySection(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $response = $this->call('GET', $this->path());

        $this->assertOk($response);
        $body = self::bodyOf($response);

        foreach (LivretController::SECTION_KEYS as $key) {
            self::assertStringContainsString($this->livret['id'] . '/' . $key, $body, $key);
        }
    }

    public function testAnUnknownLivretIs404(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $this->assertStatus(404, 'GET', '/livrets/999999');
    }

    public function testANonNumericLivretIdIsTreatedAsUnknown(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $this->assertStatus(404, 'GET', '/livrets/not-a-number');
    }

    // --------------------------------------------------------- sections

    #[DataProvider('sectionKeyProvider')]
    public function testEverySectionRendersForEachLinkedRole(string $key): void
    {
        foreach (['apprentice_id', 'tutor_id', 'trainer_id'] as $role) {
            $this->startCleanSession();
            $this->resetStatics();
            $this->actingAs($this->livret[$role]);

            $this->assertOk($this->call('GET', $this->path($key)));
        }
    }

    /** @return array<string, array{string}> */
    public static function sectionKeyProvider(): array
    {
        $cases = [];
        foreach (LivretController::SECTION_KEYS as $key) {
            $cases[$key] = [$key];
        }
        return $cases;
    }

    public function testEverySectionRendersForAnAdmin(): void
    {
        $this->actingAs(Factory::user('admin'));

        foreach (LivretController::SECTION_KEYS as $key) {
            $this->assertOk($this->call('GET', $this->path($key)));
        }
    }

    public function testAnUnknownSectionKeyIs404(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $this->assertStatus(404, 'GET', $this->path('s99'));
        $this->assertStatus(404, 'GET', $this->path('../../etc/passwd'));
    }

    public function testAGuestNeverReachesTheSectionSaveLogic(): void
    {
        // saveSection() re-checks Auth::user() after loadLivret(). That second
        // check is unreachable in practice — loadLivret() already rejects a
        // guest with a 403 — so it stays as a type guard, and this test pins
        // the behaviour it protects.
        $this->assertRedirect($this->post($this->path('s2')), '/login');

        $source = (string) file_get_contents(base_path('src/Controllers/LivretController.php'));
        self::assertMatchesRegularExpression(
            '/private function loadLivret.*?\$user === null \|\| !Authorizer::canView/s',
            $source,
            'loadLivret() must keep rejecting guests before saveSection() runs.',
        );
    }

    // ------------------------------------------------------------ saves

    public function testS0CannotBeSaved(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->assertStatus(404, 'POST', $this->path('s0'), ['_token' => $this->csrfToken()]);
    }

    public function testTheTutorSavesTheBehaviourGrid(): void
    {
        $this->actingAs($this->livret['tutor_id']);
        $criterionId = (int) CatalogRepository::behaviorCriteria()[0]['id'];

        $response = $this->post($this->path('s2'), [
            'ratings' => [$criterionId => ['debut' => 'plus', 'fin' => '']],
            'moments' => ['debut' => ['filled_on' => '2026-01-10', 'filled_name' => '  Marie  ']],
        ]);

        $this->assertRedirect($response, $this->path('s2'));

        self::assertSame(
            ['debut' => 'plus'],
            BehaviorRepository::ratings($this->livret['id'])[$criterionId],
        );
        self::assertSame('Marie', BehaviorRepository::moments($this->livret['id'])['debut']['filled_name']);
    }

    public function testInvalidBehaviourInputIsDiscarded(): void
    {
        $this->actingAs($this->livret['tutor_id']);
        $criterionId = (int) CatalogRepository::behaviorCriteria()[0]['id'];

        $this->post($this->path('s2'), [
            'ratings' => [
                $criterionId => ['debut' => 'not-a-level', 'nonsense' => 'plus'],
                999999       => ['debut' => 'plus'],
                'abc'        => 'not-an-array',
            ],
            'moments' => 'not-an-array',
        ]);

        self::assertSame([], BehaviorRepository::ratings($this->livret['id']));
    }

    public function testTheTrainerSavesTheCompetencyLog(): void
    {
        $this->actingAs($this->livret['trainer_id']);
        $id = $this->competencyId();

        $this->post($this->path('s3a'), [
            'log' => [$id => ['eval_date' => '2026-05-04', 'note' => ' Bien ']],
        ]);

        self::assertSame(
            ['eval_date' => '2026-05-04', 'note' => 'Bien'],
            CompetencyLogRepository::forLivret($this->livret['id'])[$id],
        );
    }

    public function testAnInvalidDateIsStoredAsNull(): void
    {
        $this->actingAs($this->livret['trainer_id']);
        $id = $this->competencyId();

        $this->post($this->path('s3a'), [
            'log' => [$id => ['eval_date' => '31/02/2026', 'note' => 'x']],
        ]);

        self::assertNull(CompetencyLogRepository::forLivret($this->livret['id'])[$id]['eval_date']);
    }

    public function testAnImpossibleCalendarDateIsRejected(): void
    {
        $this->actingAs($this->livret['trainer_id']);
        $id = $this->competencyId();

        $this->post($this->path('s3a'), ['log' => [$id => ['eval_date' => '2026-02-31', 'note' => 'x']]]);

        self::assertNull(CompetencyLogRepository::forLivret($this->livret['id'])[$id]['eval_date']);
    }

    public function testTheTrainerSavesTheCcpEvaluationAndPercentagesAreClamped(): void
    {
        $this->actingAs($this->livret['trainer_id']);

        $this->post($this->path('s3b'), [
            'ccp' => [
                1 => ['eval_date' => '2026-05-04', 'trainer_comment' => 'ok', 'acquisition_pct' => '150'],
                2 => ['eval_date' => '', 'trainer_comment' => '', 'acquisition_pct' => 'abc'],
                3 => ['eval_date' => '', 'trainer_comment' => '', 'acquisition_pct' => '-5'],
            ],
        ]);

        $rows = CcpEvalRepository::forLivret($this->livret['id']);

        self::assertSame(100, $rows[1]['acquisition_pct'], 'Percentages above 100 are clamped.');
        self::assertNull($rows[2]['acquisition_pct'], 'Non-numeric input is discarded.');
        self::assertNull($rows[3]['acquisition_pct'], 'A negative value is not a digit string.');
    }

    public function testTheDossierPartsAreSavedByTheirOwnAuthor(): void
    {
        $this->actingAs($this->livret['apprentice_id']);
        $this->post($this->path('s3c'), [
            'part'    => 'apprentice',
            'dossier' => [1 => ['context_text' => 'Contexte', 'problematic_text' => 'Problème']],
        ]);

        $this->startCleanSession();
        $this->resetStatics();
        $this->actingAs($this->livret['tutor_id']);
        $this->post($this->path('s3c'), [
            'part'    => 'tutor',
            'dossier' => [1 => ['tutor_opinion' => 'favorable', 'tutor_remarks' => 'RAS']],
        ]);

        $this->startCleanSession();
        $this->resetStatics();
        $this->actingAs($this->livret['trainer_id']);
        $this->post($this->path('s3c'), [
            'part'    => 'trainer',
            'dossier' => [3 => ['trainer_opinion' => 'defavorable', 'trainer_remarks' => 'À revoir']],
        ]);

        $rows = DossierRepository::forLivret($this->livret['id']);

        self::assertSame('Contexte', $rows[1]['context_text']);
        self::assertSame('favorable', $rows[1]['tutor_opinion']);
        self::assertSame('defavorable', $rows[3]['trainer_opinion']);
    }

    public function testAnInvalidDossierOpinionIsStoredAsNull(): void
    {
        $this->actingAs($this->livret['tutor_id']);

        $this->post($this->path('s3c'), [
            'part'    => 'tutor',
            'dossier' => [1 => ['tutor_opinion' => 'wildly-invalid', 'tutor_remarks' => 'x']],
        ]);

        self::assertNull(DossierRepository::forLivret($this->livret['id'])[1]['tutor_opinion']);
    }

    public function testANonArrayDossierPayloadIsTolerated(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $this->post($this->path('s3c'), ['part' => 'apprentice', 'dossier' => 'not-an-array']);

        $rows = DossierRepository::forLivret($this->livret['id']);

        self::assertNull($rows[1]['context_text']);
        self::assertNull($rows[3]['context_text']);
    }

    public function testTheApprenticeSavesCompanyActivities(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $this->post($this->path('s4'), [
            'part'   => 'activities',
            'ccp_no' => '2',
            'rows'   => [
                ['activity_text' => 'Réassort', 'means_text' => 'Outil interne'],
                'not-an-array',
                ['activity_text' => '', 'means_text' => ''],
            ],
        ]);

        $rows = CompanyActivityRepository::activities($this->livret['id'])[2];

        self::assertCount(1, $rows);
        self::assertSame('Réassort', $rows[0]['activity_text']);
    }

    public function testAnUnknownCcpNumberIs404(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        $this->assertStatus(404, 'POST', $this->path('s4'), [
            '_token' => $this->csrfToken(),
            'part'   => 'activities',
            'ccp_no' => '9',
            'rows'   => [],
        ]);
    }

    public function testTheTutorSavesTheCompanyComments(): void
    {
        $this->actingAs($this->livret['tutor_id']);

        $this->post($this->path('s4'), [
            'part'     => 'comment',
            'comments' => [1 => ' Bon travail ', 2 => '', 3 => 'RAS'],
        ]);

        $comments = CompanyActivityRepository::comments($this->livret['id']);

        self::assertSame('Bon travail', $comments[1]);
        self::assertSame('', $comments[2]);
        self::assertSame('RAS', $comments[3]);
    }

    public function testAnUnknownS4PartIsForbidden(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->assertStatus(403, 'POST', $this->path('s4'), [
            '_token' => $this->csrfToken(),
            'part'   => 'something-else',
        ]);
    }

    public function testAnUnknownS3cPartIsForbidden(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->assertStatus(403, 'POST', $this->path('s3c'), [
            '_token' => $this->csrfToken(),
            'part'   => 'something-else',
        ]);
    }

    public function testTheTrainerSavesTheTransversalSection(): void
    {
        $this->actingAs($this->livret['trainer_id']);
        $batId = (int) CatalogRepository::batModules()[0]['id'];

        $this->post($this->path('s5'), [
            'transversal'     => [$batId => ['bat_date' => '2026-03-03', 'acquired' => '1']],
            'trainer_comment' => ' Très bien ',
        ]);

        self::assertSame(
            ['bat_date' => '2026-03-03', 'acquired' => 1],
            TransversalRepository::forLivret($this->livret['id'])[$batId],
        );
        self::assertSame('Très bien', TransversalRepository::comment($this->livret['id']));
    }

    public function testAnUnrecognisedBooleanBecomesNull(): void
    {
        $this->actingAs($this->livret['trainer_id']);
        $batId = (int) CatalogRepository::batModules()[0]['id'];

        $this->post($this->path('s5'), [
            'transversal' => [$batId => ['bat_date' => '', 'acquired' => 'maybe']],
        ]);

        self::assertNull(TransversalRepository::forLivret($this->livret['id'])[$batId]['acquired']);
    }

    public function testBothEvaluatorsSaveTheFinalEvaluationIndependently(): void
    {
        $competencyId = $this->competencyId();

        $this->actingAs($this->livret['trainer_id']);
        $this->post($this->path('s6'), [
            'part'    => 'trainer',
            'ratings' => [$competencyId => '1'],
            'comment' => 'Avis formateur',
        ]);

        $this->startCleanSession();
        $this->resetStatics();
        $this->actingAs($this->livret['tutor_id']);
        $this->post($this->path('s6'), [
            'part'    => 'tutor',
            'ratings' => [$competencyId => '0'],
            'comment' => 'Avis tuteur',
        ]);

        self::assertSame(
            ['trainer_acquired' => 1, 'tutor_acquired' => 0],
            FinalEvalRepository::ratings($this->livret['id'])[$competencyId],
        );
        self::assertSame(
            ['trainer_comment' => 'Avis formateur', 'tutor_comment' => 'Avis tuteur'],
            FinalEvalRepository::comments($this->livret['id']),
        );
    }

    public function testAnUnknownS6PartIsForbidden(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->assertStatus(403, 'POST', $this->path('s6'), [
            '_token' => $this->csrfToken(),
            'part'   => 'apprentice',
        ]);
    }

    public function testTheTrainerSavesTheReviewMeetings(): void
    {
        $this->actingAs($this->livret['trainer_id']);

        $this->post($this->path('s7'), [
            'meetings' => [
                'debut' => [
                    'meeting_date'     => '2026-01-15',
                    'assessment_text'  => ' Bilan ',
                    'action_plan_text' => '',
                ],
                'fin' => 'not-an-array',
            ],
        ]);

        $rows = ReviewMeetingRepository::forLivret($this->livret['id']);

        self::assertSame('2026-01-15', $rows['debut']['meeting_date']);
        self::assertSame('Bilan', $rows['debut']['assessment_text']);
        self::assertNull($rows['debut']['action_plan_text']);
        self::assertNull($rows['fin']['meeting_date']);
    }

    public function testSavingFlashesASuccessMessage(): void
    {
        $this->actingAs($this->livret['trainer_id']);

        $this->post($this->path('s7'), ['meetings' => []]);

        self::assertSame(__('livret.saved'), $_SESSION['_flash_new']['success']);
    }

    public function testACompletedLivretIsReadOnlyForTheLinkedRoles(): void
    {
        Db::execute('UPDATE livrets SET status = ? WHERE id = ?', ['completed', $this->livret['id']]);

        $this->actingAs($this->livret['tutor_id']);

        $this->assertStatus(403, 'POST', $this->path('s2'), ['_token' => $this->csrfToken()]);
        $this->assertOk($this->call("GET", $this->path("s2")));
    }
}
