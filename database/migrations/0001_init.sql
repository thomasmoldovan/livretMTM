-- 0001_init.sql — Phase 0 core schema.
-- Identity/accounts, cohorts, livrets, and the (empty) reference-catalog tables.
-- Per-section livret_* tables are added in later phases (see PLAN.md §4).
-- Engine: InnoDB, utf8mb4/utf8mb4_unicode_ci throughout.

-- ----------------------------------------------------------------------------
-- Identity & accounts
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NULL,               -- NULL until the user sets it via invite link
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    role          ENUM('apprentice','tutor','trainer','admin') NOT NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at TIMESTAMP NULL DEFAULT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    type       ENUM('invite','reset') NOT NULL,
    token_hash CHAR(64) NOT NULL,                  -- sha-256 hex of the emailed token
    expires_at TIMESTAMP NOT NULL,
    used_at    TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pr_user (user_id),
    KEY idx_pr_token (token_hash),
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Cohorts & livrets
-- ----------------------------------------------------------------------------
CREATE TABLE promotions (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    label      VARCHAR(150) NOT NULL,
    year       SMALLINT UNSIGNED NOT NULL,
    start_date DATE NULL DEFAULT NULL,
    end_date   DATE NULL DEFAULT NULL,
    status     ENUM('active','archived') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_promotions_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE livrets (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    promotion_id       INT UNSIGNED NOT NULL,
    apprentice_user_id INT UNSIGNED NOT NULL,      -- 1:1 apprentice <-> livret
    tutor_user_id      INT UNSIGNED NOT NULL,      -- exactly one tutor
    trainer_user_id    INT UNSIGNED NOT NULL,      -- exactly one trainer
    company_name       VARCHAR(190) NULL DEFAULT NULL,
    contract_type      VARCHAR(100) NULL DEFAULT NULL,
    status             ENUM('draft','in_progress','completed','archived') NOT NULL DEFAULT 'draft',
    created_by         INT UNSIGNED NULL DEFAULT NULL,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completed_at       TIMESTAMP NULL DEFAULT NULL,
    archived_at        TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_livrets_apprentice (apprentice_user_id),
    KEY idx_livrets_promotion (promotion_id),
    KEY idx_livrets_tutor (tutor_user_id),
    KEY idx_livrets_trainer (trainer_user_id),
    KEY idx_livrets_status (status),
    CONSTRAINT fk_livrets_promotion  FOREIGN KEY (promotion_id)       REFERENCES promotions (id),
    CONSTRAINT fk_livrets_apprentice FOREIGN KEY (apprentice_user_id) REFERENCES users (id),
    CONSTRAINT fk_livrets_tutor      FOREIGN KEY (tutor_user_id)      REFERENCES users (id),
    CONSTRAINT fk_livrets_trainer    FOREIGN KEY (trainer_user_id)    REFERENCES users (id),
    CONSTRAINT fk_livrets_creator    FOREIGN KEY (created_by)         REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Reference catalogs (structure now; French labels seeded in Phase 4 from the
-- booklet PDF — see PLAN.md §7). Tables created here so FKs can reference them.
-- ----------------------------------------------------------------------------
CREATE TABLE ref_competencies (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ccp_no    TINYINT UNSIGNED NOT NULL,           -- 1..3
    module_no TINYINT UNSIGNED NOT NULL,           -- 1..10 (M1..M10)
    label     VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_competency_module (module_no),
    KEY idx_competency_ccp (ccp_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_behavior_criteria (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code      VARCHAR(50) NOT NULL,                -- stable identity across reseeds
    group_key VARCHAR(50) NOT NULL,                -- general / teamwork / qualities
    label     VARCHAR(255) NOT NULL,
    sort      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_criteria_code (code),
    KEY idx_criteria_group (group_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_bat_modules (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code  VARCHAR(10) NOT NULL,                    -- BAT1..BAT5
    label VARCHAR(255) NOT NULL,
    sort  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bat_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
