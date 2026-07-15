-- 0002_settings.sql — Phase 2: per-user tooltip preference.

ALTER TABLE users
    ADD COLUMN show_tooltips TINYINT(1) NOT NULL DEFAULT 1 AFTER is_active;
