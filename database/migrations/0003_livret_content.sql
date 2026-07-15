-- 0003_livret_content.sql — Phase 4: per-section livret content tables (PLAN.md §4.4).
-- Validation/locking (the `validations` table) is deferred to Phase 5.
-- Engine: InnoDB, utf8mb4/utf8mb4_unicode_ci throughout.

-- ----------------------------------------------------------------------------
-- S2 — Tutor evaluation: professional aptitudes & behavior (18 criteria x 3 moments)
-- ----------------------------------------------------------------------------
CREATE TABLE livret_behavior_ratings (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id    INT UNSIGNED NOT NULL,
    criterion_id INT UNSIGNED NOT NULL,
    moment       ENUM('debut','en_cours','fin') NOT NULL,
    level        ENUM('minus','mid','plus') NULL DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_behavior_rating (livret_id, criterion_id, moment),
    KEY idx_behavior_rating_criterion (criterion_id),
    CONSTRAINT fk_behavior_rating_livret    FOREIGN KEY (livret_id)    REFERENCES livrets (id) ON DELETE CASCADE,
    CONSTRAINT fk_behavior_rating_criterion FOREIGN KEY (criterion_id) REFERENCES ref_behavior_criteria (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE livret_behavior_moments (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id  INT UNSIGNED NOT NULL,
    moment     ENUM('debut','en_cours','fin') NOT NULL,
    filled_on  DATE NULL DEFAULT NULL,
    filled_name VARCHAR(190) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_behavior_moment (livret_id, moment),
    CONSTRAINT fk_behavior_moment_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S3a — Competency evaluation log (one row per module M1..M10)
-- ----------------------------------------------------------------------------
CREATE TABLE livret_competency_log (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id     INT UNSIGNED NOT NULL,
    competency_id INT UNSIGNED NOT NULL,
    eval_date     DATE NULL DEFAULT NULL,
    note          TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_competency_log (livret_id, competency_id),
    CONSTRAINT fk_competency_log_livret     FOREIGN KEY (livret_id)     REFERENCES livrets (id) ON DELETE CASCADE,
    CONSTRAINT fk_competency_log_competency FOREIGN KEY (competency_id) REFERENCES ref_competencies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S3b — CCP evaluation (one row per CCP 1..3)
-- ----------------------------------------------------------------------------
CREATE TABLE livret_ccp_eval (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id        INT UNSIGNED NOT NULL,
    ccp_no           TINYINT UNSIGNED NOT NULL,
    eval_date        DATE NULL DEFAULT NULL,
    trainer_comment  TEXT NULL,
    acquisition_pct  TINYINT UNSIGNED NULL DEFAULT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ccp_eval (livret_id, ccp_no),
    CONSTRAINT fk_ccp_eval_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S3c — Problem-framing dossier (CCP 1 & 3 only)
-- ----------------------------------------------------------------------------
CREATE TABLE livret_dossier (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id        INT UNSIGNED NOT NULL,
    ccp_no           TINYINT UNSIGNED NOT NULL,               -- 1 or 3
    context_text     TEXT NULL,
    problematic_text TEXT NULL,
    tutor_opinion    ENUM('favorable','a_ajuster','defavorable') NULL DEFAULT NULL,
    tutor_remarks    TEXT NULL,
    trainer_opinion  ENUM('favorable','a_ajuster','defavorable') NULL DEFAULT NULL,
    trainer_remarks  TEXT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dossier (livret_id, ccp_no),
    CONSTRAINT fk_dossier_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S4 — Company activities (repeatable rows + per-CCP tutor comment)
-- ----------------------------------------------------------------------------
CREATE TABLE livret_company_activities (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id     INT UNSIGNED NOT NULL,
    ccp_no        TINYINT UNSIGNED NOT NULL,
    sort          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    activity_text TEXT NULL,
    means_text    TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_company_activities_livret_ccp (livret_id, ccp_no),
    CONSTRAINT fk_company_activities_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE livret_company_blocks (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id     INT UNSIGNED NOT NULL,
    ccp_no        TINYINT UNSIGNED NOT NULL,
    tutor_comment TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_company_block (livret_id, ccp_no),
    CONSTRAINT fk_company_block_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S5 — Transversal activities (BAT 1..5) + trainer comment
-- ----------------------------------------------------------------------------
CREATE TABLE livret_transversal (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id  INT UNSIGNED NOT NULL,
    bat_id     INT UNSIGNED NOT NULL,
    bat_date   DATE NULL DEFAULT NULL,
    acquired   TINYINT(1) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_transversal (livret_id, bat_id),
    CONSTRAINT fk_transversal_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE,
    CONSTRAINT fk_transversal_bat    FOREIGN KEY (bat_id)    REFERENCES ref_bat_modules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE livret_transversal_meta (
    livret_id      INT UNSIGNED NOT NULL,
    trainer_comment TEXT NULL,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (livret_id),
    CONSTRAINT fk_transversal_meta_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S6 — End-of-training evaluation (one row per competency) + global comments
-- ----------------------------------------------------------------------------
CREATE TABLE livret_final_eval (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id        INT UNSIGNED NOT NULL,
    competency_id    INT UNSIGNED NOT NULL,
    trainer_acquired TINYINT(1) NULL DEFAULT NULL,
    tutor_acquired   TINYINT(1) NULL DEFAULT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_final_eval (livret_id, competency_id),
    CONSTRAINT fk_final_eval_livret     FOREIGN KEY (livret_id)     REFERENCES livrets (id) ON DELETE CASCADE,
    CONSTRAINT fk_final_eval_competency FOREIGN KEY (competency_id) REFERENCES ref_competencies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE livret_final_comments (
    livret_id       INT UNSIGNED NOT NULL,
    trainer_comment TEXT NULL,
    tutor_comment   TEXT NULL,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (livret_id),
    CONSTRAINT fk_final_comments_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- S7 — Review meetings (3 fixed moments)
-- ----------------------------------------------------------------------------
CREATE TABLE livret_review_meetings (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    livret_id        INT UNSIGNED NOT NULL,
    moment           ENUM('debut','mi_parcours','fin') NOT NULL,
    meeting_date     DATE NULL DEFAULT NULL,
    assessment_text  TEXT NULL,
    action_plan_text TEXT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_review_meeting (livret_id, moment),
    CONSTRAINT fk_review_meeting_livret FOREIGN KEY (livret_id) REFERENCES livrets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
