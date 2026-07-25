<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Repositories\LivretRepository;
use Tests\Support\Factory;
use Tests\Support\TestCase;

final class LivretRepositoryTest extends TestCase
{
    public function testFindJoinsThePromotionAndTheThreeParticipants(): void
    {
        $livret = Factory::livret();

        $row = LivretRepository::find($livret['id']);

        self::assertNotNull($row);
        self::assertSame($livret['id'], (int) $row['id']);
        self::assertArrayHasKey('promotion_label', $row);
        self::assertArrayHasKey('apprentice_first', $row);
        self::assertArrayHasKey('tutor_email', $row);
        self::assertArrayHasKey('trainer_last', $row);
        self::assertSame('ACME SA', $row['company_name']);
    }

    public function testFindReturnsNullForAnUnknownId(): void
    {
        self::assertNull(LivretRepository::find(999999));
    }

    public function testForApprenticeReturnsOnlyTheOwnLivret(): void
    {
        $mine   = Factory::livret();
        $theirs = Factory::livret();

        $rows = LivretRepository::forApprentice($mine['apprentice_id']);

        self::assertCount(1, $rows);
        self::assertSame($mine['id'], (int) $rows[0]['id']);
        self::assertNotSame($theirs['id'], (int) $rows[0]['id']);
    }

    public function testForTutorReturnsEveryAssignedLivret(): void
    {
        $first  = Factory::livret();
        $second = Factory::livret(['tutor_id' => $first['tutor_id']]);
        Factory::livret();

        $rows = LivretRepository::forTutor($first['tutor_id']);

        self::assertCount(2, $rows);
        self::assertEqualsCanonicalizing(
            [$first['id'], $second['id']],
            array_map(static fn (array $r): int => (int) $r['id'], $rows),
        );
    }

    public function testForTrainerReturnsEveryAssignedLivret(): void
    {
        $first  = Factory::livret();
        Factory::livret(['trainer_id' => $first['trainer_id']]);

        self::assertCount(2, LivretRepository::forTrainer($first['trainer_id']));
    }

    public function testTheRoleScopedQueriesAreEmptyForAnUnrelatedUser(): void
    {
        Factory::livret();
        $stranger = Factory::user('apprentice');

        self::assertSame([], LivretRepository::forApprentice($stranger));
        self::assertSame([], LivretRepository::forTutor($stranger));
        self::assertSame([], LivretRepository::forTrainer($stranger));
    }
}
