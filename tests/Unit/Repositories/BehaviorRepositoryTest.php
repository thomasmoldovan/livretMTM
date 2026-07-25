<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Core\Db;
use App\Repositories\BehaviorRepository;
use App\Repositories\CatalogRepository;
use Tests\Support\Factory;
use Tests\Support\TestCase;

final class BehaviorRepositoryTest extends TestCase
{
    private int $livretId;
    private int $criterionId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->livretId    = Factory::livret()['id'];
        $this->criterionId = (int) CatalogRepository::behaviorCriteria()[0]['id'];
    }

    public function testMomentsConstantMatchesTheSchemaEnum(): void
    {
        self::assertSame(['debut', 'en_cours', 'fin'], BehaviorRepository::MOMENTS);
    }

    public function testRatingsAndMomentsStartEmpty(): void
    {
        self::assertSame([], BehaviorRepository::ratings($this->livretId));
        self::assertSame([], BehaviorRepository::moments($this->livretId));
    }

    public function testSaveStoresRatingsKeyedByCriterionAndMoment(): void
    {
        BehaviorRepository::save(
            $this->livretId,
            [$this->criterionId => ['debut' => 'plus', 'fin' => 'mid']],
            [],
        );

        self::assertSame(
            [$this->criterionId => ['debut' => 'plus', 'fin' => 'mid']],
            BehaviorRepository::ratings($this->livretId),
        );
    }

    public function testSaveUpsertsAnExistingRating(): void
    {
        BehaviorRepository::save($this->livretId, [$this->criterionId => ['debut' => 'minus']], []);
        BehaviorRepository::save($this->livretId, [$this->criterionId => ['debut' => 'plus']], []);

        self::assertSame('plus', BehaviorRepository::ratings($this->livretId)[$this->criterionId]['debut']);
        self::assertSame(
            1,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_behavior_ratings WHERE livret_id = ?', [$this->livretId]),
        );
    }

    public function testSaveSkipsNullLevelsAndUnknownMoments(): void
    {
        BehaviorRepository::save(
            $this->livretId,
            [$this->criterionId => ['debut' => null, 'nonsense' => 'plus']],
            [],
        );

        self::assertSame([], BehaviorRepository::ratings($this->livretId));
    }

    public function testSaveAlwaysWritesARowForEveryMoment(): void
    {
        BehaviorRepository::save($this->livretId, [], [
            'debut' => ['filled_on' => '2026-01-15', 'filled_name' => 'Marie Durand'],
        ]);

        $moments = BehaviorRepository::moments($this->livretId);

        self::assertCount(3, $moments);
        self::assertSame('2026-01-15', $moments['debut']['filled_on']);
        self::assertSame('Marie Durand', $moments['debut']['filled_name']);
        self::assertNull($moments['en_cours']['filled_on']);
        self::assertNull($moments['fin']['filled_name']);
    }

    public function testSaveUpsertsMomentMetadata(): void
    {
        BehaviorRepository::save($this->livretId, [], ['fin' => ['filled_on' => '2026-01-01', 'filled_name' => 'A']]);
        BehaviorRepository::save($this->livretId, [], ['fin' => ['filled_on' => '2026-06-30', 'filled_name' => 'B']]);

        self::assertSame(
            ['filled_on' => '2026-06-30', 'filled_name' => 'B'],
            BehaviorRepository::moments($this->livretId)['fin'],
        );
        self::assertSame(
            3,
            (int) Db::scalar('SELECT COUNT(*) FROM livret_behavior_moments WHERE livret_id = ?', [$this->livretId]),
        );
    }

    public function testEmptyMomentStringsBecomeNull(): void
    {
        BehaviorRepository::save($this->livretId, [], ['debut' => ['filled_on' => '', 'filled_name' => '']]);

        self::assertNull(BehaviorRepository::moments($this->livretId)['debut']['filled_on']);
        self::assertNull(BehaviorRepository::moments($this->livretId)['debut']['filled_name']);
    }

    public function testDataIsScopedToItsLivret(): void
    {
        $other = Factory::livret()['id'];

        BehaviorRepository::save($this->livretId, [$this->criterionId => ['debut' => 'plus']], []);

        self::assertSame([], BehaviorRepository::ratings($other));
    }
}
