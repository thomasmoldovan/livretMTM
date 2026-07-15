<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * Read access to the static reference catalogs (competencies, behavior
 * criteria, BAT modules) seeded by database/seeds/0002_reference_catalogs.php.
 * Cached per-request — these barely change and are read by every section page.
 */
final class CatalogRepository
{
    /** @var list<array<string, mixed>>|null */
    private static ?array $competencies = null;

    /** @var list<array<string, mixed>>|null */
    private static ?array $behaviorCriteria = null;

    /** @var list<array<string, mixed>>|null */
    private static ?array $batModules = null;

    /** @return list<array<string, mixed>> */
    public static function competencies(): array
    {
        return self::$competencies ??= Db::fetchAll('SELECT * FROM ref_competencies ORDER BY module_no');
    }

    /** @return list<array<string, mixed>> */
    public static function competenciesForCcp(int $ccpNo): array
    {
        return array_values(array_filter(
            self::competencies(),
            static fn (array $c): bool => (int) $c['ccp_no'] === $ccpNo,
        ));
    }

    /** @return list<array<string, mixed>> */
    public static function behaviorCriteria(): array
    {
        return self::$behaviorCriteria ??= Db::fetchAll('SELECT * FROM ref_behavior_criteria ORDER BY sort');
    }

    /** @return list<array<string, mixed>> */
    public static function batModules(): array
    {
        return self::$batModules ??= Db::fetchAll('SELECT * FROM ref_bat_modules ORDER BY sort');
    }
}
