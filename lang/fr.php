<?php

/**
 * Central French strings (i18n-ready).
 *
 * Access via __('group.key'), with :placeholder substitution. Single source of
 * truth for user-facing text — French only for now, structured for later i18n.
 */

declare(strict_types=1);

return [
    'nav' => [
        'dashboard' => 'Tableau de bord',
        'login'     => 'Connexion',
        'logout'    => 'Déconnexion',
    ],

    'auth' => [
        'login_title'    => 'Connexion',
        'login_subtitle' => 'Accédez à votre livret de suivi.',
        'email'          => 'Adresse e-mail',
        'password'       => 'Mot de passe',
        'submit'         => 'Se connecter',
        'invalid'        => 'E-mail ou mot de passe incorrect.',
        'fill_fields'    => 'Veuillez renseigner votre e-mail et votre mot de passe.',
        'welcome_back'   => 'Bienvenue, :name.',
        'logged_out'     => 'Vous êtes déconnecté·e.',
        'please_login'   => 'Veuillez vous connecter pour continuer.',
    ],

    'roles' => [
        'apprentice' => 'Apprenant·e',
        'tutor'      => 'Tuteur·rice',
        'trainer'    => 'Formateur·rice',
        'admin'      => 'Administration',
    ],

    'dashboard' => [
        'title'       => 'Tableau de bord',
        'greeting'    => 'Bonjour, :name',
        'placeholder' => 'Votre espace est prêt. Les vues par rôle (livrets et actions en attente) arriveront dans une prochaine étape.',
        'account'     => 'Compte',
        'role'        => 'Rôle',
        'last_login'  => 'Dernière connexion',
        'never'       => '—',
    ],

    'errors' => [
        'back_home' => "Retour à l'accueil",
    ],

    'footer' => [
        'org'   => 'SAS ICF Atlantique Formation — Saint-Nazaire',
        'legal' => 'ZAC de Grandchamps, 5 avenue Barbara, 44570 TRIGNAC — Tél. 02 40 01 92 51 — SIRET 538 065 624 00024',
    ],
];
