# Livret de Suivi MEM — Implementation Plan

> Companion to [REQUIREMENTS.md](REQUIREMENTS.md) (what to build) and [SUMMARY.md](SUMMARY.md) (context).
> This is the **technical plan**: architecture, database schema, permission model, and a phased build order.
> **No application code exists yet** — this document precedes it.

---

## 1. Tech decisions & dependencies

| Area | Choice |
|------|--------|
| Runtime | **PHP 8.2**, no framework (custom micro-structure) |
| Database | **MySQL** (InnoDB, `utf8mb4`) via **PDO** (prepared statements) |
| Front end | **TailwindCSS** (built via CLI) + **jQuery** (vendored locally, no CDN) |
| Templating | Plain PHP views + a tiny `View`/layout renderer |
| Config | **`.env`** via `vlucas/phpdotenv` |
| PDF | **`dompdf/dompdf`** (HTML → PDF) |
| Email (password reset) | **`phpmailer/phpmailer`** (SMTP from `.env`; dev logs the link) |
| Autoload | Composer **PSR-4** (`App\` → `src/`) |
| Dev tools | Tailwind CLI (`package.json`), optional `phpunit` later |

**Composer:** `vlucas/phpdotenv`, `dompdf/dompdf`, `phpmailer/phpmailer`.
**Assumption:** one **role per user** (a person who is both tutor and trainer gets two accounts). Multi-role can be added later without schema change (see §5 note).

---

## 2. Directory structure

```
libre/
├─ public/                  # ← Apache document root (or vhost) 
│  ├─ index.php             # front controller (single entry point)
│  ├─ .htaccess             # rewrite all non-file requests → index.php
│  └─ assets/
│     ├─ css/app.css        # Tailwind build output
│     ├─ js/app.js          # app JS (uses jQuery)
│     ├─ js/jquery.min.js   # vendored
│     └─ img/               # logo, favicon
├─ src/
│  ├─ Core/                 # Router, Request, Response, View, Db, Config, Session, Csrf, Auth
│  ├─ Controllers/          # Auth, Dashboard, Livret, Section*, Admin*, Guide, Pdf
│  ├─ Repositories/         # DB access per aggregate (UserRepo, LivretRepo, …)
│  ├─ Middleware/           # RequireAuth, RequireRole, LoadLivret
│  ├─ Services/             # Authorizer, ValidationService, AuditService, PdfService, MailService
│  └─ Support/              # helpers (e(), Lang, dates)
├─ views/
│  ├─ layouts/app.php       # shell (nav, branding)
│  ├─ partials/             # tooltip, section header, validation-bar
│  ├─ auth/  livret/  admin/  guide/  pdf/
├─ lang/fr.php              # central keyed French strings (i18n-ready)
├─ database/
│  ├─ migrations/           # 0001_init.sql, 0002_…  (plain SQL)
│  └─ seeds/                # reference catalogs + first admin
├─ storage/logs/            # app + audit fallback logs
├─ config/                  # config.php (reads env), routes.php
├─ vendor/                  # composer (gitignored)
├─ tailwind.config.js  package.json
├─ composer.json  .env  .env.example
└─ README/REQUIREMENTS/SUMMARY/QUESTIONS/PLAN .md
```

Only `public/` is web-exposed; `src/`, `config/`, `database/`, `storage/`, `.env` sit **above** the web root logically (enforced by pointing the doc root at `public/`).

---

## 3. Runtime architecture (no framework)

**Request lifecycle:** `public/index.php` → load Composer autoload + `.env` → build `Config` → start hardened `Session` → `Router` matches `METHOD /path` from `config/routes.php` → run middleware (auth, role, load-livret) → controller action → `View` renders a PHP template into `layouts/app.php` → `Response`.

Core pieces:
- **Router** — array route table `[method, pattern, handler, middleware[]]`; supports `{id}` params.
- **Config** — typed access to `.env` (DB creds, APP_URL, SMTP, APP_ENV/DEBUG).
- **Db** — thin PDO wrapper (prepared statements, `utf8mb4`, exceptions).
- **Session/Auth** — native PHP sessions; `password_hash()`/`password_verify()` (bcrypt/argon2id); login throttle; "current user" helper.
- **Csrf** — per-session token; `@csrf` hidden field; verified on every POST/PUT/DELETE.
- **View + Lang** — `view('livret/s2', $data)`; all visible strings via `__('key')` from `lang/fr.php` (French now, extensible).
- **Authorizer** (central policy) — `can(user, action, livret, section)` resolves: privacy isolation → role→section map (REQUIREMENTS §3.9) → validation lock → livret status → **admin override**. Every controller calls it; UI hides/disables what's not allowed.
- **AuditService** — wraps writes to log field-level changes (§4).
- **ValidationService** — records timestamped validations and toggles locks.
- **PdfService** — renders `views/pdf/livret.php` via Dompdf.

---

## 4. Database schema

`utf8mb4_unicode_ci`, InnoDB, FKs with sensible `ON DELETE`. Grouped below; column lists are the intended shape (final DDL in `database/migrations/`).

### 4.1 Identity & accounts
```sql
users(
  id PK, email UNIQUE, password_hash, first_name, last_name,
  role ENUM('apprentice','tutor','trainer','admin'),
  is_active TINYINT default 1, last_login_at, created_at, updated_at
)
password_resets( id PK, user_id FK, type ENUM('invite','reset'), token_hash, expires_at, used_at, created_at )
```

### 4.2 Cohorts & livrets
```sql
promotions(  -- cohorts
  id PK, label, year SMALLINT, start_date, end_date,
  status ENUM('active','archived') default 'active', created_at
)
livrets(
  id PK, promotion_id FK,
  apprentice_user_id FK UNIQUE,     -- 1:1 apprentice ↔ livret
  tutor_user_id   FK,               -- exactly one tutor
  trainer_user_id FK,               -- exactly one trainer
  company_name, contract_type,
  status ENUM('draft','in_progress','completed','archived') default 'draft',
  created_by FK->users, created_at, updated_at, completed_at, archived_at
)
```

### 4.3 Reference catalogs (seeded, French labels)
```sql
ref_competencies(     id PK, ccp_no TINYINT, module_no TINYINT, label )   -- M1..M10
ref_behavior_criteria(id PK, group_key, label, sort )                     -- 18 rows (S2)
ref_bat_modules(      id PK, code, label, sort )                          -- BAT1..5 (S5)
```
Static prose (objectives, mode d'emploi, exam detail, guiding questions, format reminders) lives in `lang/fr.php` + Guide views — **not** user data.

### 4.4 Livret content (per section) — all `FK livret_id`, timestamps
```sql
-- S2 behaviour grid
livret_behavior_ratings( id, livret_id, criterion_id FK, moment ENUM('debut','en_cours','fin'),
                         level ENUM('minus','mid','plus') NULL,
                         UNIQUE(livret_id,criterion_id,moment) )
livret_behavior_moments( livret_id, moment, filled_on DATE, filled_name,
                         UNIQUE(livret_id,moment) )

-- S3a competency log (one row per module M1..M10)
livret_competency_log( id, livret_id, competency_id FK, eval_date DATE, note TEXT )

-- S3b CCP evaluation (one row per CCP 1..3)
livret_ccp_eval( id, livret_id, ccp_no TINYINT, eval_date DATE,
                 trainer_comment TEXT, acquisition_pct TINYINT NULL,  -- 0..100
                 UNIQUE(livret_id,ccp_no) )

-- S3c problem-framing dossier (CCP 1 & 3 only)
livret_dossier( id, livret_id, ccp_no TINYINT,             -- 1 or 3
                context_text TEXT, problematic_text TEXT,
                tutor_opinion   ENUM('favorable','a_ajuster','defavorable') NULL, tutor_remarks TEXT,
                trainer_opinion ENUM('favorable','a_ajuster','defavorable') NULL, trainer_remarks TEXT,
                UNIQUE(livret_id,ccp_no) )

-- S4 company activities (repeatable rows + per-CCP tutor comment)
livret_company_activities( id, livret_id, ccp_no TINYINT, sort, activity_text TEXT, means_text TEXT )
livret_company_blocks( livret_id, ccp_no TINYINT, tutor_comment TEXT, UNIQUE(livret_id,ccp_no) )

-- S5 transversal (one row per BAT) + trainer comment
livret_transversal( id, livret_id, bat_id FK, bat_date DATE, acquired TINYINT NULL,
                    UNIQUE(livret_id,bat_id) )
livret_transversal_meta( livret_id UNIQUE, trainer_comment TEXT )

-- S6 end-of-training eval (one row per competency) + global comments
livret_final_eval( id, livret_id, competency_id FK,
                   trainer_acquired TINYINT NULL, tutor_acquired TINYINT NULL,
                   UNIQUE(livret_id,competency_id) )
livret_final_comments( livret_id UNIQUE, trainer_comment TEXT, tutor_comment TEXT )

-- S7 review meetings (3 fixed moments)
livret_review_meetings( id, livret_id, moment ENUM('debut','mi_parcours','fin'),
                        meeting_date DATE, assessment_text TEXT, action_plan_text TEXT,
                        UNIQUE(livret_id,moment) )
```

### 4.5 Validations (e-signatures) & locking
```sql
validations(
  id PK, livret_id FK, section_key,        -- e.g. 'S3b:ccp1', 'S7:debut:tutor'
  role ENUM('apprentice','tutor','trainer'),
  validated_by_user_id FK, validated_at,
  is_locked TINYINT default 1,
  reopened_by_user_id FK NULL, reopened_at NULL,
  UNIQUE(livret_id, section_key, role)
)
```
A block's editability for a role = "no active (locked) validation by that role" (Authorizer). Admin reopen clears the lock. PDF reads these for the "Validé par … le …" lines.

### 4.6 Audit trail (full change history)
```sql
audit_log(
  id PK, at, user_id FK, livret_id FK NULL,
  action ENUM('create','update','validate','reopen','delete','login','export'),
  entity_table, entity_id, changes JSON,   -- {field:{old,new}}
  ip
)
```

### 4.7 Section → storage map (quick reference)
S0→`livrets` · S2→`livret_behavior_*` · S3a→`livret_competency_log` · S3b→`livret_ccp_eval` · S3c→`livret_dossier` · S4→`livret_company_*` · S5→`livret_transversal*` · S6→`livret_final_*` · S7→`livret_review_meetings`. S1/S8 = static (Guide/help).

---

## 5. Authorization model

A single **Authorizer** answers `canEdit(user, livret, sectionKey)` and `canView(user, livret)`:

1. **View:** admin → all; else user must be the livret's apprentice/tutor/trainer.
2. **Edit** requires, in order: user is linked **and** the role owns that section (REQUIREMENTS §3.9) **and** no active validation-lock for that role on that block **and** livret status ≠ `archived`/`completed` — **OR** user is **admin** (override, may also reopen).
3. **Validate** requires edit rights on the block; writing a `validations` row locks it.

> **Multi-role note:** if later a person must hold two roles, add a `user_roles` join table and switch `users.role` to a default; the Authorizer signature stays the same.

---

## 6. Key flows

- **Login / invite / reset:** email+password → session. New accounts get an emailed **set-password invite link**; "forgot password" works the same way — both use tokened links in `password_resets` (`type` = invite/reset). In dev (XAMPP, no mailer) the link is logged.
- **Create livret (admin):** pick promotion → create/select apprentice, tutor, trainer accounts (invite emails sent) → set company/contract → status `draft`.
- **Fill a section:** role opens section form → partial save (autosave/Save button) → AuditService logs diffs → status flips `draft`→`in_progress` on first content.
- **Validate & lock:** role clicks *Valider* → `validations` row (name+role+date) → block locked; admin can *Rouvrir*.
- **Complete:** admin marks `completed` (locks all except admin) → clean PDF available.
- **Export PDF (admin):** render print view → Dompdf; `DRAFT` watermark unless `completed`.
- **Archive:** admin archives a cohort/livret → hidden from active lists, still viewable/exportable.

---

## 7. Build milestones (phased)

> **MVP (first deliverable) — a thin vertical slice** that proves the whole architecture end-to-end:
> Phase 0 skeleton → **Auth** (login + invite/set-password) → **Admin** creates one livret + the apprentice/tutor/trainer accounts → **three representative section forms**: **S0 Identity** (admin, text), **S2 Behavior grid** (tutor, radio grid), **S3b one CCP evaluation** (trainer, textarea + number) → **role-gated view + save** + a minimal per-role dashboard listing the livret.
> These three sections deliberately cover the main input archetypes (text fields, a checkbox/radio grid, and comment+number). **Deferred from MVP:** PDF, full audit, help/Guide, cohorts, and validation-locking (locking is the *first* increment right after MVP).

Status legend: ✅ done · 🔨 in progress · ⬜ planned. Update the row when a phase lands.

| Phase | Deliverable | Status |
|------|-------------|--------|
| **0 — Skeleton** | Composer + deps, `.env` loader, front controller, Router, View/layout, PDO `Db`, Session/CSRF, Tailwind build, `lang/fr.php`, base branding (Appendix E). | ✅ **Done** — 2026-07-15 (`ac1f50d`) |
| **1 — Auth** | Login/logout, hashed passwords, self-service email reset, session guard, roles; seed first admin. | 🔨 Login/logout/guard/roles + admin seed done (2026-07-15, `admin@libre.com`); **email invite + reset deferred** |
| **2 — Admin core** | User CRUD, promotions (cohorts) CRUD, livret create + assign apprentice/tutor/trainer, statuses. | ✅ **Done** — 2026-07-15 |
| **3 — Shell & dashboards** | Per-role dashboard (livrets + pending), livret overview + section nav, privacy isolation wired to Authorizer. | ✅ **Done** — 2026-07-15 |
| **4 — Section forms** | Seed catalogs (competencies/criteria/BAT); build S0, S2, S3a/b/c, S4, S5, S6, S7 with partial saves, French labels, **info-icon tooltips**; apply **Appendix D corrections**. | ✅ **Done** — 2026-07-15 |
| **5 — Validation & locking** | *Valider*/*Rouvrir* actions, per-block locks, admin override. | ⬜ Planned |
| **6 — Audit trail** | Field-level change logging on all writes + validation/login/export events; admin audit view. | ⬜ Planned |
| **7 — PDF export** | Print template + Dompdf, draft watermark, validations rendered, admin-only. | ⬜ Planned |
| **8 — Help & Guide** | Tooltip content, Guide page (objectives, mode d'emploi, synoptic, exam), who-fills-what, FAQ, contact. | ⬜ Planned |
| **9 — Hardening** | CSRF/validation/error pages, security pass, GDPR delete/anonymize, responsive + branding polish, seed/demo data. | ⬜ Planned |

Each phase is independently testable with one real livret before moving on (mirrors the "test with 1 apprentice first" guidance).

---

## 8. Front-end / build

- **Tailwind** compiled by the CLI (`npx tailwindcss -i src.css -o public/assets/css/app.css --watch`), scanning `views/**`. `tailwind.config.js` sets the ICF palette (navy `#1F3864`, pale blue `#D6E0F0`, accent `#2E75B6`) as theme tokens.
- **jQuery** vendored in `public/assets/js` (no CDN, for portability/offline). Used for: autosave, add/remove repeatable rows (S4), tooltip toggles, confirm dialogs.
- **Print/PDF** uses a dedicated stylesheet so Dompdf output stays faithful to branding.

---

## 9. Security checklist (baked into every phase)

Prepared statements everywhere · `password_hash`/`verify` · CSRF on all mutations · output escaping (`e()`) · authorization on **every** request (never trust hidden fields) · session cookie flags (`HttpOnly`, `SameSite`, `Secure` in prod) · rate-limit login/reset · validate/whitelist all inputs (enums, 0–100, dates) · least-privilege DB user · errors hidden in prod (`APP_DEBUG`).

---

## 10. Deferred (post-v1)

Email notifications/reminders · drawn/qualified e-signatures · **file uploads/attachments** (dossier & diaporama live outside the app) · bulk import · automatic GDPR purge · multi-role users · production hosting choice (build host-agnostic now).

---

## 11. First concrete steps (Phase 0, when we start coding)

1. `composer require vlucas/phpdotenv dompdf/dompdf phpmailer/phpmailer` + PSR-4 autoload (`App\` → `src/`).
2. Point XAMPP/Apache doc root (or a vhost) at `public/`; add `.htaccess` rewrite.
3. Build `Core` (Config, Db, Router, View, Session, Csrf, Auth) + `layouts/app.php` with ICF branding.
4. `database/migrations/0001_init.sql` (§4) + `seeds/` (catalogs + first admin); a tiny `migrate.php` runner.
5. Tailwind pipeline + `lang/fr.php` scaffold.
