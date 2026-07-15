<?php

/**
 * Central French strings (i18n-ready).
 *
 * Access via __('group.key'). This is the single source of truth for all
 * user-facing UI text — French only for now, but structured so another
 * language could be added later without touching templates.
 */

declare(strict_types=1);

return [
    'nav' => [
        'home'  => 'Accueil',
        'guide' => 'Guide',
        'login' => 'Connexion',
    ],

    'home' => [
        'title'      => 'Accueil',
        'heading'    => 'Application initialisée',
        'subheading' => 'Le socle technique (Phase 0) est en place et fonctionnel.',
        'checks'     => 'Vérifications du socle',
        'next_label' => 'Prochaine étape',
        'next_body'  => 'Phase 1 — Authentification : connexion, invitation par e-mail et réinitialisation du mot de passe.',
    ],

    'status' => [
        'php'         => 'PHP',
        'env'         => 'Environnement',
        'db'          => 'Base de données',
        'db_ok'       => 'Connectée',
        'db_fail'     => 'Non connectée',
        'session'     => 'Session',
        'session_ok'  => 'Active',
        'csrf'        => 'Jeton CSRF',
        'csrf_ok'     => 'Présent',
        'autoload'    => 'Chargement automatique',
        'autoload_ok' => 'PSR-4 actif',
    ],

    'errors' => [
        'back_home' => "Retour à l'accueil",
    ],

    'footer' => [
        'org'   => 'SAS ICF Atlantique Formation — Saint-Nazaire',
        'legal' => 'ZAC de Grandchamps, 5 avenue Barbara, 44570 TRIGNAC — Tél. 02 40 01 92 51 — SIRET 538 065 624 00024',
    ],
];
