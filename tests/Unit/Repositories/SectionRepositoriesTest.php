<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Core\Db;
use App\Repositories\CatalogRepository;
use App\Repositories\CcpEvalRepository;
use App\Repositories\CompanyActivityRepository;
use App\Repositories\CompetencyLogRepository;
use App\Repositories\DossierRepository;
use App\Repositories\FinalEvalRepository;
use App\Repositories\ReviewMeetingRepository;
use App\Repositories\TransversalRepository;
use PDOException;
use Tests\Support\Factory;
use Tests\Support\TestCase;

/**
 * The per-section content repositories (S3a, S3b, S3c, S4, S5, S6, S7).
 *
 * The common contract is: read returns a keyed map, write upserts only the
 * columns owned by the calling role, and everything is scoped to one livret.
 */
final class SectionRepositoriesTest extends TestCase
{
    private int $livretId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->livretId = Factory::livret()['id'];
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

    // ------------------------------------------------------------ S3a log

    public function testCompetencyLogRoundTrips(): void
    {
        $id = $this->competencyId();

        self::assertSame([], CompetencyLogRepository::forLivret($this->livretId));

        CompetencyLogRepository::save($this->livretId, [
            $id => ['eval_date' => '2026-03-01', 'note' => 'Bonne progression'],
        ]);

        self::assertSame(
            [$id => ['eval_date' => '2026-03-01', 'note' => 'Bonne progression']],
            CompetencyLogRepository::forLivret($this->livretId),
        );
    }

    public function testCompetencyLogUpsertsAndClearsWithNulls(): void
    {
        $id = $this->competencyId(2);

        CompetencyLogRepository::save($this->livretId, [$id => ['eval_date' => '2026-03-01', 'note' => 'first']]);
        CompetencyLogRepository::save($this->livretId, [$id => ['eval_date' => null, 'note' => null]]);

        self::assertSame(
            [$id => ['eval_date' => null, 'note' => null]],
            CompetencyLogRepository::forLivret($this->livretId),
        );
        self::assertSame(
            1,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_competency_log WHERE livret_id = ?', [$this->livretId]),
        );
    }

    // ----------------------------------------------------------- S3b CCP

    public function testCcpEvalRoundTripsAndCastsThePercentage(): void
    {
        CcpEvalRepository::save($this->livretId, [
            1 => ['eval_date' => '2026-04-02', 'trainer_comment' => 'Acquis', 'acquisition_pct' => 80],
            2 => ['eval_date' => null, 'trainer_comment' => null, 'acquisition_pct' => null],
        ]);

        $rows = CcpEvalRepository::forLivret($this->livretId);

        self::assertSame(80, $rows[1]['acquisition_pct']);
        self::assertSame('Acquis', $rows[1]['trainer_comment']);
        self::assertNull($rows[2]['acquisition_pct']);
        self::assertArrayNotHasKey(3, $rows);
    }

    public function testCcpEvalUpsertsInPlace(): void
    {
        CcpEvalRepository::save($this->livretId, [1 => ['eval_date' => null, 'trainer_comment' => 'a', 'acquisition_pct' => 10]]);
        CcpEvalRepository::save($this->livretId, [1 => ['eval_date' => null, 'trainer_comment' => 'b', 'acquisition_pct' => 90]]);

        self::assertSame(90, CcpEvalRepository::forLivret($this->livretId)[1]['acquisition_pct']);
        self::assertSame(
            1,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_ccp_eval WHERE livret_id = ?', [$this->livretId]),
        );
    }

    public function testCcpEvalAcceptsZeroPercent(): void
    {
        CcpEvalRepository::save($this->livretId, [3 => ['eval_date' => null, 'trainer_comment' => null, 'acquisition_pct' => 0]]);

        self::assertSame(0, CcpEvalRepository::forLivret($this->livretId)[3]['acquisition_pct']);
    }

    // --------------------------------------------------------- S3c dossier

    public function testDossierCcpNumbersAreOneAndThree(): void
    {
        self::assertSame([1, 3], DossierRepository::CCP_NUMBERS);
    }

    public function testTheThreeAuthorsWriteIndependentColumnsOfTheSameRow(): void
    {
        DossierRepository::saveApprentice($this->livretId, [
            1 => ['context_text' => 'Contexte', 'problematic_text' => 'Problématique'],
        ]);
        DossierRepository::saveTutor($this->livretId, [
            1 => ['tutor_opinion' => 'favorable', 'tutor_remarks' => 'RAS'],
        ]);
        DossierRepository::saveTrainer($this->livretId, [
            1 => ['trainer_opinion' => 'a_ajuster', 'trainer_remarks' => 'À revoir'],
        ]);

        $row = DossierRepository::forLivret($this->livretId)[1];

        self::assertSame('Contexte', $row['context_text']);
        self::assertSame('Problématique', $row['problematic_text']);
        self::assertSame('favorable', $row['tutor_opinion']);
        self::assertSame('RAS', $row['tutor_remarks']);
        self::assertSame('a_ajuster', $row['trainer_opinion']);
        self::assertSame('À revoir', $row['trainer_remarks']);

        self::assertSame(
            1,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_dossier WHERE livret_id = ?', [$this->livretId]),
        );
    }

    public function testATutorSaveDoesNotWipeTheApprenticeColumns(): void
    {
        DossierRepository::saveApprentice($this->livretId, [
            3 => ['context_text' => 'Gardé', 'problematic_text' => 'Gardé aussi'],
        ]);
        DossierRepository::saveTutor($this->livretId, [
            3 => ['tutor_opinion' => 'defavorable', 'tutor_remarks' => null],
        ]);

        $row = DossierRepository::forLivret($this->livretId)[3];

        self::assertSame('Gardé', $row['context_text']);
        self::assertSame('defavorable', $row['tutor_opinion']);
    }

    public function testDossierStartsEmpty(): void
    {
        self::assertSame([], DossierRepository::forLivret($this->livretId));
    }

    public function testAnInvalidOpinionIsRejectedByTheSchema(): void
    {
        $this->expectException(PDOException::class);

        DossierRepository::saveTutor($this->livretId, [
            1 => ['tutor_opinion' => 'not-an-enum-value', 'tutor_remarks' => null],
        ]);
    }

    // ------------------------------------------------------- S4 activities

    public function testCompanyActivityCcpNumbers(): void
    {
        self::assertSame([1, 2, 3], CompanyActivityRepository::CCP_NUMBERS);
    }

    public function testActivitiesAreReplacedWholesaleAndReSorted(): void
    {
        CompanyActivityRepository::saveActivities($this->livretId, 1, [
            ['activity_text' => 'A', 'means_text' => 'M-A'],
            ['activity_text' => 'B', 'means_text' => 'M-B'],
        ]);
        CompanyActivityRepository::saveActivities($this->livretId, 1, [
            ['activity_text' => 'C', 'means_text' => 'M-C'],
        ]);

        $rows = CompanyActivityRepository::activities($this->livretId)[1];

        self::assertCount(1, $rows);
        self::assertSame('C', $rows[0]['activity_text']);
        self::assertSame(10, (int) $rows[0]['sort']);
    }

    public function testBlankActivityRowsAreDropped(): void
    {
        CompanyActivityRepository::saveActivities($this->livretId, 2, [
            ['activity_text' => '  ', 'means_text' => ''],
            ['activity_text' => 'Réel', 'means_text' => ''],
            ['activity_text' => null, 'means_text' => null],
        ]);

        $rows = CompanyActivityRepository::activities($this->livretId)[2];

        self::assertCount(1, $rows);
        self::assertSame('Réel', $rows[0]['activity_text']);
        self::assertNull($rows[0]['means_text']);
    }

    public function testSavingOneCcpLeavesTheOthersAlone(): void
    {
        CompanyActivityRepository::saveActivities($this->livretId, 1, [['activity_text' => 'CCP1', 'means_text' => null]]);
        CompanyActivityRepository::saveActivities($this->livretId, 3, [['activity_text' => 'CCP3', 'means_text' => null]]);
        CompanyActivityRepository::saveActivities($this->livretId, 1, []);

        $activities = CompanyActivityRepository::activities($this->livretId);

        self::assertArrayNotHasKey(1, $activities);
        self::assertSame('CCP3', $activities[3][0]['activity_text']);
    }

    public function testSaveActivitiesRollsBackWhenAnInsertFails(): void
    {
        CompanyActivityRepository::saveActivities($this->livretId, 1, [['activity_text' => 'Existant', 'means_text' => null]]);

        $tooLongForTheColumn = str_repeat('x', 70000); // exceeds TEXT's 65535 bytes

        try {
            CompanyActivityRepository::saveActivities($this->livretId, 1, [
                ['activity_text' => 'Nouveau', 'means_text' => null],
                ['activity_text' => 'ok', 'means_text' => $tooLongForTheColumn],
            ]);
            self::fail('Expected the oversized insert to fail.');
        } catch (PDOException) {
            // expected
        }

        self::assertSame(
            'Existant',
            CompanyActivityRepository::activities($this->livretId)[1][0]['activity_text'],
            'A failed save must leave the previous rows untouched.',
        );
    }

    public function testTutorCommentsRoundTripAndUpsert(): void
    {
        self::assertSame([], CompanyActivityRepository::comments($this->livretId));

        CompanyActivityRepository::saveComment($this->livretId, 1, 'Premier avis');
        CompanyActivityRepository::saveComment($this->livretId, 1, 'Avis révisé');
        CompanyActivityRepository::saveComment($this->livretId, 2, null);

        $comments = CompanyActivityRepository::comments($this->livretId);

        self::assertSame('Avis révisé', $comments[1]);
        self::assertSame('', $comments[2]);
    }

    // ------------------------------------------------------ S5 transversal

    public function testTransversalRoundTripsRowsAndComment(): void
    {
        $batId = (int) CatalogRepository::batModules()[0]['id'];

        self::assertSame([], TransversalRepository::forLivret($this->livretId));
        self::assertNull(TransversalRepository::comment($this->livretId));

        TransversalRepository::save(
            $this->livretId,
            [$batId => ['bat_date' => '2026-02-10', 'acquired' => 1]],
            'Tout est acquis',
        );

        self::assertSame(
            [$batId => ['bat_date' => '2026-02-10', 'acquired' => 1]],
            TransversalRepository::forLivret($this->livretId),
        );
        self::assertSame('Tout est acquis', TransversalRepository::comment($this->livretId));
    }

    public function testTransversalUpsertsAndAcceptsNulls(): void
    {
        $batId = (int) CatalogRepository::batModules()[1]['id'];

        TransversalRepository::save($this->livretId, [$batId => ['bat_date' => '2026-02-10', 'acquired' => 1]], 'a');
        TransversalRepository::save($this->livretId, [$batId => ['bat_date' => null, 'acquired' => 0]], null);

        self::assertSame(
            [$batId => ['bat_date' => null, 'acquired' => 0]],
            TransversalRepository::forLivret($this->livretId),
        );
        self::assertNull(TransversalRepository::comment($this->livretId));
        self::assertSame(
            1,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_transversal_meta WHERE livret_id = ?', [$this->livretId]),
        );
    }

    // ------------------------------------------------------- S6 final eval

    public function testFinalEvalKeepsTrainerAndTutorColumnsSeparate(): void
    {
        $first  = $this->competencyId(1);
        $second = $this->competencyId(2);

        self::assertSame([], FinalEvalRepository::ratings($this->livretId));
        self::assertSame(
            ['trainer_comment' => null, 'tutor_comment' => null],
            FinalEvalRepository::comments($this->livretId),
        );

        FinalEvalRepository::saveTrainer($this->livretId, [$first => 1, $second => 0], 'Avis formateur');
        FinalEvalRepository::saveTutor($this->livretId, [$first => 0, $second => null], 'Avis tuteur');

        $ratings = FinalEvalRepository::ratings($this->livretId);

        self::assertSame(['trainer_acquired' => 1, 'tutor_acquired' => 0], $ratings[$first]);
        self::assertSame(['trainer_acquired' => 0, 'tutor_acquired' => null], $ratings[$second]);
        self::assertSame(
            ['trainer_comment' => 'Avis formateur', 'tutor_comment' => 'Avis tuteur'],
            FinalEvalRepository::comments($this->livretId),
        );
    }

    public function testTheTutorSaveDoesNotOverwriteTheTrainerComment(): void
    {
        FinalEvalRepository::saveTrainer($this->livretId, [], 'Gardé');
        FinalEvalRepository::saveTutor($this->livretId, [], null);

        self::assertSame('Gardé', FinalEvalRepository::comments($this->livretId)['trainer_comment']);
        self::assertNull(FinalEvalRepository::comments($this->livretId)['tutor_comment']);
    }

    // ---------------------------------------------------- S7 review meeting

    public function testReviewMeetingMomentsConstant(): void
    {
        self::assertSame(['debut', 'mi_parcours', 'fin'], ReviewMeetingRepository::MOMENTS);
    }

    public function testReviewMeetingsRoundTripAndUpsert(): void
    {
        self::assertSame([], ReviewMeetingRepository::forLivret($this->livretId));

        ReviewMeetingRepository::save($this->livretId, [
            'debut' => [
                'meeting_date'     => '2026-01-20',
                'assessment_text'  => 'Bon départ',
                'action_plan_text' => 'Continuer',
            ],
        ]);
        ReviewMeetingRepository::save($this->livretId, [
            'debut' => [
                'meeting_date'     => '2026-01-21',
                'assessment_text'  => 'Corrigé',
                'action_plan_text' => null,
            ],
        ]);

        $rows = ReviewMeetingRepository::forLivret($this->livretId);

        self::assertCount(1, $rows, 'Only the submitted moment is written.');
        self::assertSame('2026-01-21', $rows['debut']['meeting_date']);
        self::assertSame('Corrigé', $rows['debut']['assessment_text']);
        self::assertNull($rows['debut']['action_plan_text']);
    }

    public function testReviewMeetingSaveIgnoresUnknownMoments(): void
    {
        ReviewMeetingRepository::save($this->livretId, [
            'bogus' => ['meeting_date' => '2026-01-20', 'assessment_text' => 'x', 'action_plan_text' => 'y'],
        ]);

        self::assertSame([], ReviewMeetingRepository::forLivret($this->livretId));
    }

    public function testEverySectionRepositoryScopesReadsToOneLivret(): void
    {
        $other = Factory::livret()['id'];

        CompetencyLogRepository::save($this->livretId, [$this->competencyId() => ['eval_date' => '2026-01-01', 'note' => 'x']]);
        CcpEvalRepository::save($this->livretId, [1 => ['eval_date' => null, 'trainer_comment' => 'x', 'acquisition_pct' => 1]]);
        DossierRepository::saveApprentice($this->livretId, [1 => ['context_text' => 'x', 'problematic_text' => null]]);
        CompanyActivityRepository::saveActivities($this->livretId, 1, [['activity_text' => 'x', 'means_text' => null]]);
        CompanyActivityRepository::saveComment($this->livretId, 1, 'x');
        TransversalRepository::save($this->livretId, [], 'x');
        FinalEvalRepository::saveTrainer($this->livretId, [], 'x');
        ReviewMeetingRepository::save($this->livretId, ['fin' => ['meeting_date' => null, 'assessment_text' => 'x', 'action_plan_text' => null]]);

        self::assertSame([], CompetencyLogRepository::forLivret($other));
        self::assertSame([], CcpEvalRepository::forLivret($other));
        self::assertSame([], DossierRepository::forLivret($other));
        self::assertSame([], CompanyActivityRepository::activities($other));
        self::assertSame([], CompanyActivityRepository::comments($other));
        self::assertSame([], TransversalRepository::forLivret($other));
        self::assertNull(TransversalRepository::comment($other));
        self::assertSame([], FinalEvalRepository::ratings($other));
        self::assertSame(['trainer_comment' => null, 'tutor_comment' => null], FinalEvalRepository::comments($other));
        self::assertSame([], ReviewMeetingRepository::forLivret($other));
    }
}
