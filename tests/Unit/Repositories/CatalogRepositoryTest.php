<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Core\Db;
use App\Repositories\CatalogRepository;
use Tests\Support\TestCase;

final class CatalogRepositoryTest extends TestCase
{
    public function testCompetenciesAreTheTenSeededModulesInOrder(): void
    {
        $competencies = CatalogRepository::competencies();

        self::assertCount(10, $competencies);
        self::assertSame(range(1, 10), array_map(
            static fn (array $c): int => (int) $c['module_no'],
            $competencies,
        ));
    }

    public function testCompetenciesAreCachedForTheRequest(): void
    {
        $first = CatalogRepository::competencies();

        Db::execute('DELETE FROM ref_competencies WHERE module_no = 10');

        try {
            self::assertSame($first, CatalogRepository::competencies());
        } finally {
            // Restore the reference row for the rest of the suite.
            Db::execute(
                'INSERT INTO ref_competencies (module_no, ccp_no, label) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE label = VALUES(label)',
                [10, 3, "Proposer des actions correctives à sa hiérarchie et assurer le suivi du plan d'actions de son périmètre"],
            );
        }
    }

    public function testCompetenciesForCcpFiltersByCcpNumber(): void
    {
        self::assertCount(4, CatalogRepository::competenciesForCcp(1));
        self::assertCount(3, CatalogRepository::competenciesForCcp(2));
        self::assertCount(3, CatalogRepository::competenciesForCcp(3));
        self::assertSame([], CatalogRepository::competenciesForCcp(9));
    }

    public function testCompetenciesForCcpReturnsAListWithSequentialKeys(): void
    {
        $rows = CatalogRepository::competenciesForCcp(3);

        self::assertSame([0, 1, 2], array_keys($rows));
    }

    public function testBehaviorCriteriaAreSeededAndSorted(): void
    {
        $criteria = CatalogRepository::behaviorCriteria();

        self::assertNotEmpty($criteria);

        $sorts = array_map(static fn (array $c): int => (int) $c['sort'], $criteria);
        $ordered = $sorts;
        sort($ordered);

        self::assertSame($ordered, $sorts);
        self::assertNotEmpty(array_column($criteria, 'group_key'));
    }

    public function testBatModulesAreTheFiveSeededModules(): void
    {
        $bats = CatalogRepository::batModules();

        self::assertCount(5, $bats);
        self::assertArrayHasKey('label', $bats[0]);
    }

    public function testEachCatalogIsCachedIndependently(): void
    {
        self::assertSame(CatalogRepository::behaviorCriteria(), CatalogRepository::behaviorCriteria());
        self::assertSame(CatalogRepository::batModules(), CatalogRepository::batModules());
    }
}
