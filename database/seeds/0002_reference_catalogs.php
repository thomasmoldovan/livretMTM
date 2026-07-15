<?php

/**
 * Seed the static reference catalogs used by the section forms (Phase 4):
 * the 10 REM competencies (M1..M10), the 17 behavior-evaluation criteria
 * (S2), and the 5 transversal BAT modules (S5). Wording is transcribed
 * verbatim from the source booklet ("Livret de suivi MEM 2026 Majeur.pdf"),
 * applying the Appendix D corrections (REQUIREMENTS.md). Idempotent by
 * natural key (upsert), so re-running after a label tweak is safe.
 */

declare(strict_types=1);

return function (PDO $pdo): void {
    $competencies = [
        ['module_no' => 1,  'ccp_no' => 1, 'label' => "Animer l'équipe de son périmètre"],
        ['module_no' => 2,  'ccp_no' => 1, 'label' => "Planifier et coordonner l'activité de l'équipe de son périmètre"],
        ['module_no' => 3,  'ccp_no' => 1, 'label' => 'Accompagner la performance individuelle des collaborateurs de son périmètre'],
        ['module_no' => 4,  'ccp_no' => 1, 'label' => "Contribuer aux processus de recrutement et d'intégration des collaborateurs de son périmètre"],
        ['module_no' => 5,  'ccp_no' => 2, 'label' => "Gérer l'approvisionnement de son périmètre"],
        ['module_no' => 6,  'ccp_no' => 2, 'label' => "Organiser et mettre en œuvre le merchandising de l'offre de produits et de services de son périmètre"],
        ['module_no' => 7,  'ccp_no' => 2, 'label' => "Participer à l'amélioration de l'expérience client de son périmètre"],
        ['module_no' => 8,  'ccp_no' => 3, 'label' => 'Analyser la performance commerciale de son périmètre'],
        ['module_no' => 9,  'ccp_no' => 3, 'label' => 'Analyser la rentabilité de son périmètre'],
        ['module_no' => 10, 'ccp_no' => 3, 'label' => "Proposer des actions correctives à sa hiérarchie et assurer le suivi du plan d'actions de son périmètre"],
    ];

    $upsertCompetency = $pdo->prepare(
        'INSERT INTO ref_competencies (module_no, ccp_no, label) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE ccp_no = VALUES(ccp_no), label = VALUES(label)'
    );
    foreach ($competencies as $c) {
        $upsertCompetency->execute([$c['module_no'], $c['ccp_no'], $c['label']]);
    }
    echo '    - ref_competencies: ' . count($competencies) . " rows\n";

    $criteria = [
        // Comportement général
        ['code' => 'general_punctuality', 'group_key' => 'general', 'sort' => 10, 'label' => 'Ponctualité'],
        ['code' => 'general_dress',       'group_key' => 'general', 'sort' => 20, 'label' => 'Tenue professionnelle adaptée'],
        ['code' => 'general_expression',  'group_key' => 'general', 'sort' => 30, 'label' => "Clarté d'expression – langage adapté"],
        ['code' => 'general_politeness',  'group_key' => 'general', 'sort' => 40, 'label' => 'Politesse / amabilité avec le client, les collègues, la hiérarchie'],
        // Travail en équipe
        ['code' => 'teamwork_instructions', 'group_key' => 'teamwork', 'sort' => 50, 'label' => 'Respect des consignes'],
        ['code' => 'teamwork_integration',  'group_key' => 'teamwork', 'sort' => 60, 'label' => "Intégration dans l'équipe"],
        ['code' => 'teamwork_ability',      'group_key' => 'teamwork', 'sort' => 70, 'label' => 'Capacité à travailler en équipe'],
        // Qualités professionnelles
        ['code' => 'quality_initiative',      'group_key' => 'qualities', 'sort' => 80,  'label' => "Prise d'initiative"],
        ['code' => 'quality_discretion',      'group_key' => 'qualities', 'sort' => 90,  'label' => 'Discrétion professionnelle / confidentialité'],
        ['code' => 'quality_safety',          'group_key' => 'qualities', 'sort' => 100, 'label' => 'Respect des règles de sécurité'],
        ['code' => 'quality_organization',    'group_key' => 'qualities', 'sort' => 110, 'label' => "Sens de l'organisation"],
        ['code' => 'quality_curiosity',       'group_key' => 'qualities', 'sort' => 120, 'label' => "Curiosité / ouverture d'esprit"],
        ['code' => 'quality_adaptability',    'group_key' => 'qualities', 'sort' => 130, 'label' => 'Adaptabilité aux situations et contraintes'],
        ['code' => 'quality_comprehension',   'group_key' => 'qualities', 'sort' => 140, 'label' => 'Rapidité de compréhension'],
        ['code' => 'quality_dynamism',        'group_key' => 'qualities', 'sort' => 150, 'label' => 'Dynamisme'],
        ['code' => 'quality_selfcontrol',     'group_key' => 'qualities', 'sort' => 160, 'label' => 'Maîtrise de soi'],
        ['code' => 'quality_feedback',        'group_key' => 'qualities', 'sort' => 170, 'label' => "Acceptation d'une remarque"],
    ];

    $upsertCriterion = $pdo->prepare(
        'INSERT INTO ref_behavior_criteria (code, group_key, label, sort) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE group_key = VALUES(group_key), label = VALUES(label), sort = VALUES(sort)'
    );
    foreach ($criteria as $c) {
        $upsertCriterion->execute([$c['code'], $c['group_key'], $c['label'], $c['sort']]);
    }
    $keepCodes = array_column($criteria, 'code');
    $placeholders = implode(',', array_fill(0, count($keepCodes), '?'));
    $pdo->prepare("DELETE FROM ref_behavior_criteria WHERE code NOT IN ({$placeholders})")->execute($keepCodes);
    echo '    - ref_behavior_criteria: ' . count($criteria) . " rows\n";

    $batModules = [
        ['code' => 'BAT1', 'sort' => 10, 'label' => 'Intégrer le développement durable dans son management au quotidien dans une démarche QHSE'],
        ['code' => 'BAT2', 'sort' => 20, 'label' => 'La communication professionnelle et interpersonnelle'],
        ['code' => 'BAT3', 'sort' => 30, 'label' => "L'outil informatique"],
        ['code' => 'BAT4', 'sort' => 40, 'label' => 'Prévention, santé au travail'],
        ['code' => 'BAT5', 'sort' => 50, 'label' => "Préparation au titre professionnel et recherche d'emploi"],
    ];

    $upsertBat = $pdo->prepare(
        'INSERT INTO ref_bat_modules (code, label, sort) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort)'
    );
    foreach ($batModules as $b) {
        $upsertBat->execute([$b['code'], $b['label'], $b['sort']]);
    }
    $keepBatCodes = array_column($batModules, 'code');
    $batPlaceholders = implode(',', array_fill(0, count($keepBatCodes), '?'));
    $pdo->prepare("DELETE FROM ref_bat_modules WHERE code NOT IN ({$batPlaceholders})")->execute($keepBatCodes);
    echo '    - ref_bat_modules: ' . count($batModules) . " rows\n";
};
