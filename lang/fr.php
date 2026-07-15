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
        'admin'     => 'Administration',
        'settings'  => 'Paramètres',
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

    'settings' => [
        'title'         => 'Paramètres',
        'tooltip_label' => "Afficher les info-bulles d'aide (icône i) à côté des champs",
        'submit'        => 'Enregistrer',
        'saved'         => 'Préférences enregistrées.',
    ],

    'admin' => [
        'cancel' => 'Annuler',

        'users' => [
            'title'                    => 'Utilisateurs',
            'create_title'             => 'Créer un utilisateur',
            'edit_title'               => "Modifier l'utilisateur",
            'all_roles'                => 'Tous',
            'name'                     => 'Nom',
            'email'                    => 'E-mail',
            'role'                     => 'Rôle',
            'role_help'                => "Apprenant·e : remplit ses sections. Tuteur·rice et Formateur·rice : un seul par livret, évaluent les sections qui leur sont assignées. Administration : gère les comptes, promotions et livrets.",
            'choose_role'              => 'Choisir un rôle…',
            'status'                   => 'Statut',
            'active'                   => 'Actif',
            'inactive'                 => 'Inactif',
            'first_name'               => 'Prénom',
            'last_name'                => 'Nom',
            'password'                 => 'Mot de passe',
            'new_password'             => 'Nouveau mot de passe (optionnel)',
            'password_confirmation'    => 'Confirmation',
            'edit'                     => 'Modifier',
            'activate'                 => 'Activer',
            'deactivate'               => 'Désactiver',
            'none'                     => 'Aucun utilisateur.',
            'submit_create'            => 'Créer',
            'submit_update'            => 'Enregistrer',
            'created'                  => 'Utilisateur créé.',
            'updated'                  => 'Utilisateur mis à jour.',
            'invalid_email'            => 'Adresse e-mail invalide.',
            'email_taken'              => 'Cette adresse e-mail est déjà utilisée.',
            'missing_name'             => 'Le prénom et le nom sont obligatoires.',
            'invalid_role'             => 'Rôle invalide.',
            'password_required'       => 'Le mot de passe est obligatoire.',
            'password_too_short'      => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password_mismatch'       => 'Les mots de passe ne correspondent pas.',
            'cannot_deactivate_self'  => 'Vous ne pouvez pas désactiver votre propre compte.',
        ],

        'promotions' => [
            'title'         => 'Promotions',
            'create_title'  => 'Créer une promotion',
            'edit_title'    => 'Modifier la promotion',
            'label'         => 'Libellé',
            'year'          => 'Année',
            'dates'         => 'Dates',
            'start_date'    => 'Date de début',
            'end_date'      => 'Date de fin',
            'active'        => 'Active',
            'archived'      => 'Archivée',
            'archive'       => 'Archiver',
            'reactivate'    => 'Réactiver',
            'none'          => 'Aucune promotion.',
            'submit_create' => 'Créer',
            'submit_update' => 'Enregistrer',
            'created'       => 'Promotion créée.',
            'updated'       => 'Promotion mise à jour.',
            'missing_label' => 'Le libellé est obligatoire.',
            'invalid_year'  => 'Année invalide.',
            'invalid_date'  => 'Date invalide (format AAAA-MM-JJ).',
        ],

        'livrets' => [
            'title'             => 'Livrets',
            'create_title'      => 'Créer un livret',
            'show_title'        => 'Livret',
            'apprentice'        => 'Apprenant·e',
            'apprentice_help'   => "Seuls les apprenant·e·s actifs sans livret existant sont proposés (un livret par apprenant·e).",
            'tutor'             => 'Tuteur·rice',
            'tutor_help'        => 'Un seul tuteur ou une seule tutrice par livret.',
            'trainer'           => 'Formateur·rice',
            'trainer_help'      => 'Un seul formateur ou une seule formatrice par livret.',
            'promotion'         => 'Promotion',
            'company_name'      => 'Entreprise',
            'contract_type'     => 'Type de contrat',
            'choose'            => 'Choisir…',
            'no_promotions'     => 'Aucune promotion active. Créez-en une avant de continuer.',
            'no_apprentices'    => "Aucun·e apprenant·e disponible (tous ont déjà un livret, ou aucun compte apprenant n'existe).",
            'none'              => 'Aucun livret.',
            'view'              => 'Voir',
            'submit_create'     => 'Créer',
            'created'           => 'Livret créé.',
            'updated'           => 'Livret mis à jour.',
            'created_at'        => 'Créé le',
            'invalid_promotion' => 'Promotion invalide.',
            'invalid_apprentice' => 'Apprenant·e invalide ou déjà lié·e à un livret.',
            'invalid_tutor'     => 'Tuteur·rice invalide.',
            'invalid_trainer'   => 'Formateur·rice invalide.',
            'invalid_status'    => 'Statut invalide.',
            'change_status'     => 'Changer le statut',
            'submit_status'     => 'Mettre à jour',
            'back_to_list'      => 'Retour à la liste',
            'status_draft'       => 'Brouillon',
            'status_in_progress' => 'En cours',
            'status_completed'   => 'Terminé',
            'status_archived'    => 'Archivé',
        ],
    ],

    'footer' => [
        'org'   => 'SAS ICF Atlantique Formation — Saint-Nazaire',
        'legal' => 'ZAC de Grandchamps, 5 avenue Barbara, 44570 TRIGNAC — Tél. 02 40 01 92 51 — SIRET 538 065 624 00024',
    ],
];
