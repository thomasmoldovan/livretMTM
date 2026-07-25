<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Controllers\LivretController;
use App\Core\Db;
use App\Repositories\BehaviorRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\DossierRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Factory;
use Tests\Support\HttpTestCase;

/**
 * Insecure-direct-object-reference and cross-role write protection for
 * livrets: only the apprentice, the assigned tutor, the assigned trainer and
 * an admin may read a livret, and each section may only be written by the role
 * that owns it (REQUIREMENTS §2.2 / §3.9).
 */
final class LivretPrivacyTest extends HttpTestCase
{
    /** @var array{id: int, promotion_id: int, apprentice_id: int, tutor_id: int, trainer_id: int} */
    private array $livret;

    /** @var array{id: int, promotion_id: int, apprentice_id: int, tutor_id: int, trainer_id: int} */
    private array $otherLivret;

    protected function setUp(): void
    {
        parent::setUp();

        $this->livret      = Factory::livret();
        $this->otherLivret = Factory::livret();
    }

    // ---------------------------------------------------------------- read

    /** @return array<string, array{string}> */
    public static function outsiderRoleProvider(): array
    {
        return [
            'another apprentice' => ['apprentice'],
            'another tutor'      => ['tutor'],
            'another trainer'    => ['trainer'],
        ];
    }

    #[DataProvider('outsiderRoleProvider')]
    public function testAnUnrelatedUserCannotOpenSomeoneElsesLivret(string $role): void
    {
        $this->actingAs(Factory::user($role));

        $this->assertStatus(403, 'GET', '/livrets/' . $this->livret['id']);
    }

    #[DataProvider('outsiderRoleProvider')]
    public function testAnUnrelatedUserCannotOpenAnySectionOfSomeoneElsesLivret(string $role): void
    {
        $this->actingAs(Factory::user($role));

        foreach (LivretController::SECTION_KEYS as $key) {
            $this->assertStatus(403, 'GET', '/livrets/' . $this->livret['id'] . '/' . $key);
        }
    }

    public function testTheParticipantsOfOneLivretCannotReachAnother(): void
    {
        foreach (['apprentice_id', 'tutor_id', 'trainer_id'] as $role) {
            $this->startCleanSession();
            $this->resetStatics();
            $this->actingAs($this->livret[$role]);

            $this->assertOk($this->call('GET', '/livrets/' . $this->livret['id']));
            $this->assertStatus(403, 'GET', '/livrets/' . $this->otherLivret['id']);
        }
    }

    public function testAdminsCanReadEveryLivret(): void
    {
        $this->actingAs(Factory::user('admin'));

        $this->assertOk($this->call('GET', '/livrets/' . $this->livret['id']));
        $this->assertOk($this->call('GET', '/livrets/' . $this->otherLivret['id']));
    }

    public function testAForbiddenLivretLeaksNoContent(): void
    {
        Db::execute('UPDATE livrets SET company_name = ? WHERE id = ?', ['CONFIDENTIEL', $this->livret['id']]);
        $this->actingAs(Factory::user('tutor'));

        try {
            $this->call('GET', '/livrets/' . $this->livret['id']);
            self::fail('Expected a 403.');
        } catch (\App\Core\HttpException $e) {
            self::assertStringNotContainsString('CONFIDENTIEL', $e->getMessage());
        }
    }

    // --------------------------------------------------------------- write

    #[DataProvider('outsiderRoleProvider')]
    public function testAnUnrelatedUserCannotWriteToSomeoneElsesLivret(string $role): void
    {
        $this->actingAs(Factory::user($role));

        foreach (['s2', 's3a', 's3b', 's3c', 's4', 's5', 's6', 's7'] as $key) {
            $this->assertStatus(403, 'POST', '/livrets/' . $this->livret['id'] . '/' . $key, [
                '_token' => $this->csrfToken(),
                'part'   => $role,
            ]);
        }
    }

    /**
     * A linked user may not write a section owned by one of the other roles.
     *
     * @return array<string, array{string, string, string}> label => [role key, section, part]
     */
    public static function crossRoleWriteProvider(): array
    {
        return [
            'apprentice on tutor grid'        => ['apprentice_id', 's2', 'default'],
            'apprentice on trainer log'       => ['apprentice_id', 's3a', 'default'],
            'apprentice on trainer ccp'       => ['apprentice_id', 's3b', 'default'],
            'apprentice on tutor dossier'     => ['apprentice_id', 's3c', 'tutor'],
            'apprentice on trainer dossier'   => ['apprentice_id', 's3c', 'trainer'],
            'apprentice on tutor comment'     => ['apprentice_id', 's4', 'comment'],
            'apprentice on transversal'       => ['apprentice_id', 's5', 'default'],
            'apprentice on final trainer'     => ['apprentice_id', 's6', 'trainer'],
            'apprentice on final tutor'       => ['apprentice_id', 's6', 'tutor'],
            'apprentice on review meetings'   => ['apprentice_id', 's7', 'default'],
            'tutor on trainer log'            => ['tutor_id', 's3a', 'default'],
            'tutor on apprentice dossier'     => ['tutor_id', 's3c', 'apprentice'],
            'tutor on trainer dossier'        => ['tutor_id', 's3c', 'trainer'],
            'tutor on transversal'            => ['tutor_id', 's5', 'default'],
            'tutor on final trainer'          => ['tutor_id', 's6', 'trainer'],
            'tutor on review meetings'        => ['tutor_id', 's7', 'default'],
            'trainer on tutor grid'           => ['trainer_id', 's2', 'default'],
            'trainer on apprentice dossier'   => ['trainer_id', 's3c', 'apprentice'],
            'trainer on tutor dossier'        => ['trainer_id', 's3c', 'tutor'],
            'trainer on activities'           => ['trainer_id', 's4', 'activities'],
            'trainer on tutor comment'        => ['trainer_id', 's4', 'comment'],
            'trainer on final tutor'          => ['trainer_id', 's6', 'tutor'],
        ];
    }

    #[DataProvider('crossRoleWriteProvider')]
    public function testALinkedUserCannotWriteASectionOwnedByAnotherRole(
        string $roleKey,
        string $section,
        string $part,
    ): void {
        $this->actingAs($this->livret[$roleKey]);

        $this->assertStatus(403, 'POST', '/livrets/' . $this->livret['id'] . '/' . $section, [
            '_token' => $this->csrfToken(),
            'part'   => $part,
            'ccp_no' => '1',
        ]);
    }

    public function testTheApprenticeCannotSmuggleAnotherPartIntoAnAllowedSection(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        // S3c/apprentice is allowed, S3c/tutor is not — the part is what decides.
        $this->post('/livrets/' . $this->livret['id'] . '/s3c', [
            'part'    => 'apprentice',
            'dossier' => [1 => ['context_text' => 'Légitime', 'problematic_text' => null]],
        ]);

        $this->assertStatus(403, 'POST', '/livrets/' . $this->livret['id'] . '/s3c', [
            '_token'  => $this->csrfToken(),
            'part'    => 'tutor',
            'dossier' => [1 => ['tutor_opinion' => 'favorable', 'tutor_remarks' => 'Injecté']],
        ]);

        $row = DossierRepository::forLivret($this->livret['id'])[1];

        self::assertSame('Légitime', $row['context_text']);
        self::assertNull($row['tutor_opinion'], 'The apprentice must not be able to sign as the tutor.');
    }

    public function testAWriteTargetingAnotherLivretIdIsRejected(): void
    {
        $this->actingAs($this->livret['tutor_id']);
        $criterionId = (int) CatalogRepository::behaviorCriteria()[0]['id'];

        $this->assertStatus(403, 'POST', '/livrets/' . $this->otherLivret['id'] . '/s2', [
            '_token'  => $this->csrfToken(),
            'ratings' => [$criterionId => ['debut' => 'plus']],
        ]);

        self::assertSame([], BehaviorRepository::ratings($this->otherLivret['id']));
    }

    public function testLockingALivretStopsFurtherWritesFromEveryLinkedRole(): void
    {
        $criterionId = (int) CatalogRepository::behaviorCriteria()[0]['id'];

        $this->actingAs($this->livret['tutor_id']);
        $this->post('/livrets/' . $this->livret['id'] . '/s2', [
            'ratings' => [$criterionId => ['debut' => 'plus']],
        ]);

        Db::execute('UPDATE livrets SET status = ? WHERE id = ?', ['completed', $this->livret['id']]);

        $this->assertStatus(403, 'POST', '/livrets/' . $this->livret['id'] . '/s2', [
            '_token'  => $this->csrfToken(),
            'ratings' => [$criterionId => ['debut' => 'minus']],
        ]);

        self::assertSame(
            'plus',
            BehaviorRepository::ratings($this->livret['id'])[$criterionId]['debut'],
            'A completed livret must keep its content.',
        );
    }

    public function testAnArchivedLivretIsAlsoLocked(): void
    {
        Db::execute('UPDATE livrets SET status = ? WHERE id = ?', ['archived', $this->livret['id']]);
        $this->actingAs($this->livret['trainer_id']);

        $this->assertStatus(403, 'POST', '/livrets/' . $this->livret['id'] . '/s7', [
            '_token' => $this->csrfToken(),
        ]);
    }

    public function testTheReadOnlyViewDisablesTheFormsItCannotSubmit(): void
    {
        $this->actingAs($this->livret['apprentice_id']);

        // S2 belongs to the tutor: the apprentice sees it but cannot submit it.
        $body = self::bodyOf($this->call('GET', '/livrets/' . $this->livret['id'] . '/s2'));

        self::assertStringContainsString('disabled', $body);
    }
}
