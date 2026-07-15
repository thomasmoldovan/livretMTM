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
        'title'            => 'Tableau de bord',
        'greeting'         => 'Bonjour, :name',
        'placeholder'      => 'Votre espace est prêt.',
        'account'          => 'Compte',
        'role'             => 'Rôle',
        'last_login'       => 'Dernière connexion',
        'never'            => '—',
        'my_livret'        => 'Mon livret',
        'my_livrets'       => 'Mes livrets',
        'no_livret'        => 'Aucun livret ne vous a été assigné pour le moment.',
        'view_livret'      => 'Voir le livret',
        'admin_overview'   => "Vue d'ensemble",
        'stat_livrets'     => 'Livrets',
        'stat_users'       => 'Utilisateurs actifs',
        'stat_promotions'  => 'Promotions actives',
        'manage_livrets'   => 'Gérer les livrets',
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

    'livret' => [
        'overview_title'     => 'Livret de suivi',
        'sections_title'     => 'Sections',
        'back_to_dashboard'  => 'Retour au tableau de bord',
        'view_sections'      => 'Voir les sections',
        'section_not_ready'  => 'Cette section sera disponible à la Phase 4.',
        'back_to_livret'     => 'Retour au livret',
        'author'             => 'Rédigé par',

        'save'            => 'Enregistrer',
        'saved'           => 'Section enregistrée.',
        'locked_status'   => 'Ce livret est terminé ou archivé : lecture seule pour les rôles non-administrateurs.',
        'forbidden_edit'  => "Vous n'avez pas les droits pour modifier cette partie de la section.",
        'not_filled'      => 'Non renseigné',
        'date'            => 'Date',
        'name'            => 'Nom',
        'signature'       => 'Signature',
        'add_row'         => 'Ajouter une ligne',
        'remove_row'      => 'Supprimer',
        'invalid_input'   => 'Certaines valeurs saisies sont invalides ; elles ont été ignorées.',
    ],

    'ccp' => [
        1 => "Manager l'équipe de son périmètre au sein de l'établissement marchand",
        2 => "Développer la dynamique commerciale de son périmètre au sein de l'établissement marchand",
        3 => "Contribuer à la performance commerciale et à la rentabilité de son périmètre au sein de l'établissement marchand",
    ],

    'sections' => [
        's0'  => ['title' => 'Identité / Page de garde',                    'author' => 'Administration'],
        's2'  => ['title' => 'Aptitudes et comportement professionnels',    'author' => 'Tuteur·rice'],
        's3a' => ['title' => "Journal d'évaluation des compétences",        'author' => 'Formateur·rice'],
        's3b' => ['title' => 'Évaluation CCP',                              'author' => 'Formateur·rice'],
        's3c' => ['title' => 'Dossier de cadrage de la problématique',      'author' => 'Apprenant·e'],
        's4'  => ['title' => 'Activités en entreprise',                    'author' => 'Apprenant·e & Tuteur·rice'],
        's5'  => ['title' => 'Activités transversales (BAT)',              'author' => 'Formateur·rice'],
        's6'  => ['title' => 'Évaluation de fin de formation',             'author' => 'Formateur·rice & Tuteur·rice'],
        's7'  => ['title' => 'Entretiens-bilan',                            'author' => 'Formateur·rice'],

        's2_fields' => [
            'groups' => [
                'general'   => 'Comportement général',
                'teamwork'  => 'Travail en équipe',
                'qualities' => 'Qualités professionnelles',
            ],
            'moments' => [
                'debut'    => 'Début de formation',
                'en_cours' => 'En cours de formation',
                'fin'      => 'Fin de formation',
            ],
            'levels' => [
                'minus' => '-',
                'mid'   => '-/+',
                'plus'  => '+',
            ],
            'filled_by' => 'Renseigné par',
            'help'      => "Évaluation du tuteur : aptitudes et comportements professionnels de l'apprenant·e, à trois moments du parcours.",
        ],

        's3a_fields' => [
            'date' => 'Date',
            'note' => 'Observations',
            'help' => "Journal d'évaluation : une date et une observation par compétence, au fil des séances en centre de formation.",
        ],

        's3b_fields' => [
            'date'    => 'Date',
            'comment' => 'Commentaires du formateur',
            'pct'     => "% d'acquisition",
            'help'    => 'Évaluation de synthèse du bloc de compétences (CCP), en fin de bloc.',
        ],

        's3c_fields' => [
            'format_reminder' => [
                1 => "Document écrit, présenté en quatre parties, comporte entre 16 et 24 pages, hors page de garde, sommaire et annexe. Pour illustrer la présentation de ces travaux, le candidat conçoit un diaporama de 18 à 24 diapositives, hors page de garde et sommaire.",
                3 => "Document écrit, présenté en trois parties, comporte entre 12 et 18 pages, hors page de garde, sommaire et annexe. Pour illustrer la présentation de ces travaux, le candidat conçoit un diaporama de 12 à 18 diapositives, hors page de garde et sommaire.",
            ],
            'context'               => 'Présentation synthétique du contexte',
            'problematic'           => 'Problématique retenue',
            'problematic_template'  => 'Formulation type : « Comment / Dans quelle mesure … permet(tra) de … afin de … ? »',
            'guiding_questions_help' => "Aide à la formulation de la problématique — un fil conducteur sur les parties du dossier.",
            'guiding_questions' => [
                1 => [
                    "Partie 1 — Animer l'équipe de son périmètre" => [
                        'Comment transmettre les consignes et animer les briefings ?',
                        'Communication managériale adaptée.',
                    ],
                    "Partie 2 — Planifier et coordonner l'activité de l'équipe de son périmètre" => [
                        'Comment répartir la charge de travail ?',
                        'Gestion des imprévus et prévention des risques.',
                    ],
                    'Partie 3 — Accompagner et évaluer la performance individuelle' => [
                        'Quels leviers de motivation ?',
                        'Adéquation des accompagnements aux besoins identifiés.',
                    ],
                    "Partie 4 — Processus de recrutement et d'intégration des collaborateurs" => [
                        "Comment évaluer l'adéquation entre le profil et le poste ?",
                        "Comment personnaliser le parcours d'intégration et le suivi de la période d'essai ?",
                    ],
                ],
                3 => [
                    'Partie 1 — Analyser la performance commerciale de son périmètre' => [
                        'Quels indicateurs de performance ?',
                        'Comment respecter les délais ?',
                    ],
                    'Partie 2 — Analyser la rentabilité de son périmètre' => [
                        'Quels indicateurs clés de rentabilité ?',
                        'Comment détecter les écarts et quelles sont leurs causes ?',
                    ],
                    'Partie 3 — Proposer des actions correctives' => [
                        'Évaluation des résultats et identification des écarts persistants.',
                        "Quelles propositions d'ajustement ?",
                    ],
                ],
            ],
            'tutor_opinion'   => 'Avis du tuteur',
            'trainer_opinion' => 'Avis du formateur',
            'remarks'         => 'Remarques',
            'opinions' => [
                'favorable'   => 'Favorable',
                'a_ajuster'   => 'À ajuster',
                'defavorable' => 'Défavorable',
            ],
        ],

        's4_fields' => [
            'activity_text' => 'Activité réalisée en entreprise',
            'means_text'    => 'Périodes / moyens mobilisés',
            'comment'       => 'Commentaire du tuteur',
            'help'          => 'Activités réalisées en entreprise en lien avec ce bloc de compétences (CCP), ainsi que les périodes et moyens mobilisés.',
        ],

        's5_fields' => [
            'objective'     => 'Objectif du module',
            'acquired'      => 'Acquis',
            'not_acquired'  => 'Non acquis',
            'comment'       => 'Commentaire du formateur',
        ],

        's6_fields' => [
            'trainer_col'     => 'Formateur',
            'tutor_col'       => 'Tuteur',
            'acquired'        => 'A',
            'not_acquired'    => 'NA',
            'trainer_comment' => 'Commentaire global de la formation (formateur)',
            'tutor_comment'   => 'Commentaire global de la formation (tuteur)',
        ],

        's7_fields' => [
            'moments' => [
                'debut'       => 'Début de formation',
                'mi_parcours' => 'Mi-parcours de formation',
                'fin'         => 'Fin de formation',
            ],
            'assessment'  => 'Bilan de la période écoulée',
            'action_plan' => 'Plan d\'actions pour la prochaine période',
        ],
    ],

    'footer' => [
        'org'   => 'SAS ICF Atlantique Formation — Saint-Nazaire',
        'legal' => 'ZAC de Grandchamps, 5 avenue Barbara, 44570 TRIGNAC — Tél. 02 40 01 92 51 — SIRET 538 065 624 00024',
    ],
];
