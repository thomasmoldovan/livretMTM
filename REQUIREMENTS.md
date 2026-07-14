# Livret de Suivi MEM — Functional Requirements

> **Status: BUILD-READY SPEC.** Derived from the French booklet + Romanian consultation, verified page-by-page against the PDF. **All open questions are resolved** — decisions marked ✅ in [QUESTIONS.md](QUESTIONS.md); implementation plan in [PLAN.md](PLAN.md).
> **Stack:** custom **PHP 8.2 (no framework)**, **MySQL**, **TailwindCSS** + **jQuery**, **Composer**, **`.env`**; developed on **XAMPP** (see [SUMMARY.md](SUMMARY.md)).
> **Layout source of truth:** the booklet PDF; its instructional text is reused as in-app help (§4, Appendix C).
> **Naming:** standardize on **Manager d'Établissement Marchand (MEM)**; **REM** is the *référentiel* name only (Appendix D).

---

## 1. Purpose

Digitize the paper *"Livret de suivi de formation"* into a living, online, multi-user web application.

The livret tracks the progressive acquisition of competencies for the professional title:
- **Title:** Manager d'Établissement Marchand (MEM)
- **Level:** 5 (French RNCP), reference framework **REM** (Référentiel Emploi MEM)
- **Provider:** ICF Atlantique Formation — Saint-Nazaire
- **Structure:** 3 activity blocks (CCP) → 10 professional competencies (modules M1–M10)

The livret is **not a document to consult** — it is **filled in collaboratively** by four roles, over the whole duration of a work-study (alternance) training program.

---

## 2. Users & Roles

Exactly **four roles**. Each livret is shared by exactly **one apprentice + one tutor + one trainer**, with **Administration** as a global super-user.

| Role | FR label | Who they are | Core rights |
|------|----------|--------------|-------------|
| **Apprentice** | Apprenant·e | The learner/student | Fills their own sections; signs review meetings; reads the whole of *their own* livret only |
| **Tutor** | Tuteur·rice | Company mentor | Evaluates & validates company-side sections; reads the livrets of their apprentice(s) |
| **Trainer** | Formateur·rice | Training-center instructor | Evaluates & validates center-side sections; reads the livrets assigned to them |
| **Administration** | Administration | School staff / super-user | Creates livrets, manages accounts & cohorts, assigns members, **can edit any section and reopen locked ones**, exports PDFs |

### 2.1 Role relationships (data-model implications)

- **Apprentice ↔ Livret:** 1 : 1 (each apprentice owns exactly one livret).
- **Tutor ↔ Livret:** each livret has **exactly one tutor**; a tutor may be linked to **many** livrets.
- **Trainer ↔ Livret:** each livret has **exactly one trainer**; a trainer may be linked to **many** livrets.
- **Administration:** global — sees and manages all livrets.

### 2.2 Access-control rules (confirmed)

- Login is **individual and password-protected**. No anonymous access.
- **Privacy isolation:** an apprentice sees only their own livret; a tutor/trainer sees only the livrets they are linked to. No user may see another apprentice's livret unless assigned.
- **Field-level authoring:** each role can **edit only its own sections/fields** (per the matrix in §2.4 and §3.9); all linked users can **read** the whole livret.
- **Validation locks:** validating (signing) a block **locks it read-only**; only **Administration** can reopen a locked block.
- **Administration override:** Administration may read/manage everything **and edit any section content** and reopen locked blocks.

### 2.3 Scale

- ~**50 livrets per year**; exactly 4 people per livret; **multiple cohorts across multiple years** (concurrent + archived).
- Trainers and administration recur across many livrets → **unique accounts accumulate** over years. Account/password management must work **at scale** (no hand-crafted per-person setup).

### 2.4 Permissions matrix (role × capability)

| Capability | Apprentice | Tutor | Trainer | Admin |
|---|:---:|:---:|:---:|:---:|
| Log in | ✓ | ✓ | ✓ | ✓ |
| View a livret | own only | assigned | assigned | all |
| Create livret / assign members | – | – | – | ✓ |
| Edit identity / cover (S0) | – | – | – | ✓ |
| Fill **own** sections | ✓ | ✓ | ✓ | ✓ (any) |
| Validate / sign own sections | ✓ (review mtgs) | ✓ | ✓ | ✓ |
| Reopen a locked (validated) block | – | – | – | ✓ |
| Edit **any** section (override) | – | – | – | ✓ |
| Manage accounts / reset passwords | – | – | – | ✓ |
| Manage cohorts / archive | – | – | – | ✓ |
| Export PDF | – | – | – | ✓ |
| Delete / anonymize livret | – | – | – | ✓ |

---

## 3. The Livret — Content & Sections

Each section is **[STATIC]** (identical reference content, read-only, seeded) or **[DYNAMIC]** (filled per livret). Authorship is **confirmed** (§3.9 has the consolidated matrix + input types).

### S0 — Identity / Cover  `[DYNAMIC]`
Fields: apprentice first & last name, **Company** (Entreprise), **Tutor** name, **Contract** type.
- **Author:** Administration (on creation). **Reader:** all linked.

### S1 — Reference / Onboarding content  `[STATIC]`
- Training-center identity block (ICF Atlantique Formation, address, phone, site).
- **Objectives of the alternance** (5 bullets: acquire knowledge, develop competencies, guide toward employment, foster integration, support the learner's success).
- **How to use the livret** (links learner–company–center; 3 activity blocks & 10 competencies; center-training evaluated by trainer; company-training evaluated by tutor; at the end, made available to the jury).
- **Synoptic view of the job type** — the CCP → competency mapping (Appendix A).
- **Reader:** all. **Author:** none (seed content). *Also surfaced on the dashboard & Guide page (Appendix C).*

### S2 — Tutor Evaluation: Professional Aptitudes & Behaviors  `[DYNAMIC]`
A grid evaluated at **3 fixed moments** — *Début / En cours / Fin de formation* — each with **3 levels**: `-`, `-/+`, `+`.
Criteria groups (18 criteria total):
- **General behavior:** punctuality; suitable professional dress; clarity of expression / adapted language; politeness with clients, colleagues, hierarchy.
- **Teamwork:** respect of instructions; integration in the team; ability to work in a team.
- **Professional qualities:** initiative; discretion/confidentiality; respect of safety rules; sense of organization; curiosity/open-mindedness; adaptability; speed of comprehension; dynamism; self-control; acceptance of remarks.
- Each moment captured **Date / Name / Signature** ("Renseigné par").
- **Author:** Tutor. **Reader:** all linked.

### S3 — Per Activity Block (CCP 1, CCP 2, CCP 3)  `[DYNAMIC]`
For **each** of the three CCPs:

**S3a — Competency evaluation log** — rows for the CCP's modules (CCP1 → M1–M4, CCP2 → M5–M7, CCP3 → M8–M10), each with a **Date** and a note field.
- **Author:** Trainer. **Reader:** all linked.

**S3b — CCP evaluation** — **Date**, **Trainer's comments**, **% acquisition** (free number 0–100), then **Trainer validation** and **Tutor validation**.
- **Author:** Trainer (comment, %). **Validates:** Trainer + Tutor. **Reader:** all linked.

**S3c — Problem-framing dossier (Document de cadrage de la problématique)** — **only CCP 1 and CCP 3** (CCP 2 is assessed by the practical exam, no dossier):
- Format reminder `[STATIC]` (CCP1: 16–24 pages + 18–24 slides; CCP3: 12–18 pages + 12–18 slides) — shown as help.
- **1. Context presentation** — free-text. *Author: Apprentice.*
- **2. Help formulating the problem** — reference table of guiding questions per part `[STATIC]` (help).
- **3. Retained problematic** — free-text (template help: *"Comment / Dans quelle mesure … permet(tra) de … afin de … ?"*). *Author: Apprentice.*
- **4. Validation** — Tutor opinion (Favorable / À ajuster / Défavorable) + remarks; Trainer opinion (same) + remarks. *Validates: Tutor and Trainer.*

### S4 — Company Activities (per CCP)  `[DYNAMIC]`
For each CCP (1, 2, 3): a table of **Activities carried out in company** + **Periods / means mobilized** (~4 rows), then a **Tutor comment**.
- **Author:** Apprentice **and** Tutor **co-edit** the activity rows. **Validates:** Tutor (comment + signature). **Reader:** all linked.

### S5 — Transversal Activities (BAT 1–5)  `[DYNAMIC]`
Five cross-cutting modules, each with **Date** and **Acquired / Not acquired**:
- BAT 1 — Sustainable development in daily management (QHSE); BAT 2 — Professional & interpersonal communication; BAT 3 — IT tools; BAT 4 — Prevention, health at work; BAT 5 — Preparation for the professional title & job search.
- Plus a **Trainer comment + signature** (source mislabels this signature "tuteur" — corrected to **trainer**, Appendix D).
- **Author / validates:** Trainer. **Reader:** all linked.

### S6 — End-of-Training Competency Evaluation  `[DYNAMIC]`
Grid of **all 10 competencies** × two evaluators: **Trainer (Acquired / Not Acquired)** and **Tutor (Acquired / Not Acquired)**. Plus **global comments**: one from Trainer, one from Tutor.
- **Author:** Trainer (his column + comment); Tutor (his column + comment). **Validates:** Trainer + Tutor. **Reader:** all linked.

### S7 — Review Meetings (Entretiens-bilan)  `[DYNAMIC]`
Three fixed meetings — **Début / Mi-parcours / Fin de formation** — each with **Date**, **Assessment of the elapsed period**, **Action plan for the next period**.
- **Author:** Trainer writes the text. **Validates:** Tutor + Trainer + Apprentice (all three sign). **Reader:** all linked.

### S8 — Title Exam Procedure (Déroulement de l'épreuve)  `[STATIC]`
Reference table of exam modalities, competencies assessed, and durations (Appendix B). Read-only; also on the Guide page.

### 3.9 Authorship & input-type matrix (confirmed)

| Section | Edits (author) | Validates / signs | Input types |
|---|---|---|---|
| **S0** Identity/cover | Admin | — | text fields; contract = select |
| **S2** Behavior grid | Tutor | Tutor, per moment (date/name) | 18 criteria × 3 moments = radio (3 levels); + date per moment |
| **S3a** Competency log | Trainer | — | per module: date + textarea |
| **S3b** CCP evaluation | Trainer (comment, %) | Trainer, then Tutor | date; textarea; **number 0–100**; two validation actions |
| **S3c** Dossier (CCP 1 & 3) | Apprentice (context, problematic) | Tutor + Trainer | textareas; opinion = radio (Favorable/À ajuster/Défavorable) + remarks textarea |
| **S4** Company activities | Apprentice + Tutor (co-edit rows) | Tutor (comment) | repeatable rows (2 textareas); tutor-comment textarea |
| **S5** Transversal BAT 1–5 | Trainer | Trainer (comment) | per BAT: date + Acquis/Non-acquis radio; comment textarea |
| **S6** End-of-training eval | Trainer (col + comment), Tutor (col + comment) | Trainer + Tutor | per competency: A/NA radio × 2 evaluators; 2 comment textareas |
| **S7** Review meetings | Trainer (text) | Tutor + Trainer + Apprentice | date; 2 textareas; three validation actions |
| **S1, S8** Reference | — (seed) | — | read-only |

---

## 4. Cross-Cutting Features (confirmed)

1. **Authentication** — individual email + password; **passwords hashed** (bcrypt/argon2); accounts are activated via an emailed **set-password invite link**, and **self-service password reset by email** uses the same token mechanism; secure sessions.
2. **Role-based authorization** — enforce §2.2 / §2.4 / §3.9 on every request.
3. **Validations (e-signatures)** — a **timestamped validation** records **name + role + date** and **locks the block read-only**; **only Administration can reopen** it. No drawn/qualified e-signature.
4. **Progressive completion** — filled over months; partial per-section saves; users return and continue.
5. **Audit trail** — **full change history**: every field change logged (who, old→new value, when), plus validation events.
6. **Livret lifecycle** — statuses **Draft → In progress → Completed → Archived**. *Completed* locks editing (except Admin); *Archived* is hidden from active lists but stays viewable/exportable.
7. **PDF export** — **Administration only**; a **"DRAFT" watermark** applies until the livret is *Completed*, clean thereafter; renders all sections/grids with validations shown as **"Validé par [name] ([role]) le [date]"**; **faithful ICF branding** (Appendix E) in a modern layout.
8. **Cohort / year management** — cohort = **label + year + start/end dates**; archive past cohorts (viewable/exportable).
9. **Account management (admin)** — create/deactivate accounts, assign the tutor/trainer/apprentice to a livret, reset passwords; on creation, the app **emails the user a set-password invite link**.
10. **Per-role dashboard** — on login, each role sees their livret(s) and **pending actions** at a glance.
11. **Embedded help** — booklet guidance shown as **info-icon tooltips** (role-specific where useful), plus a browsable **Guide page** (objectives, mode d'emploi, synoptic view, exam procedure), a **"who fills what"** role guide, an **FAQ**, and a **contact/support** line. Content map in Appendix C.
12. **Visual fidelity** — forms reproduce the booklet's structure/grids closely (PDF is the reference) with ICF branding (Appendix E).

---

## 5. Non-Functional Requirements

- **Stack:** PHP **8.2**, **no framework**; **MySQL**; **TailwindCSS** + **jQuery**; **Composer**.
- **Portability:** all environment config via **`.env`** (already scaffolded) so the app moves between environments without code changes.
- **Language:** **UI in French only**, via a **central, keyed strings file (i18n-ready)** so another language could be added later with minimal rework.
- **Security & privacy:** hashed passwords, **CSRF protection**, authorization checks on every request, session hardening, output escaping. **GDPR:** personal training data on EU citizens; retention is **admin-controlled deletion/anonymization** (no automatic purge in v1; formal policy documented later).
- **Environment:** developed/run on **XAMPP** (Apache + PHP 8.2 + MySQL). Production is **not yet chosen** → build **host-agnostic** (assume PHP 8.2 + PDO/MySQLi + mbstring + GD available; confirm on the target host).
- **Scale/perf:** modest (tens of concurrent users, ~50 livrets/year) — responsive and reliable, no heavy scaling concerns.
- **Browser support:** modern evergreen browsers; usable on tablet/desktop (tutors may fill from the company).

---

## 6. Out of Scope (v1)

- The *development-process* narrative in the source documents.
- Drawn/qualified e-signatures; email notifications/reminders; bulk data import; automatic GDPR purge — all deferred (may be added later).
- **File uploads / attachments** — the full dossier & diaporama live outside the app (structured fields only). Deferred.

---

## Appendix A — Synoptic View (CCP → Competencies)

| CCP | Activity block | Modules — Professional competencies |
|-----|----------------|--------------------------------------|
| **1** | Manage the team of one's scope within the retail establishment | M1 Animate the team · M2 Plan & coordinate the team's activity · M3 Support individual performance of staff · M4 Contribute to recruitment & integration of staff |
| **2** | Develop the commercial dynamics of one's scope | M5 Manage supply/procurement · M6 Organize & implement merchandising of products/services · M7 Contribute to improving the customer experience |
| **3** | Contribute to commercial performance & profitability of one's scope | M8 Analyze commercial performance · M9 Analyze profitability · M10 Propose corrective actions to hierarchy & follow up the action plan |

## Appendix B — Title Exam Procedure (reference)

| Modality | Competencies assessed | Duration |
|----------|----------------------|----------|
| Professional situation (mise en situation) | CCP 2 competencies (M5–M7) | 4 h 00 |
| Technical interview | CCP 2 competencies (M5–M7) | 1 h 30 |
| Questioning from productions | CCP 3 (M8–M10) + CCP 1 (M1–M4) | 2 h 10 |
| Final interview | — (incl. professional dossier discussion) | 0 h 15 |
| **Total** | | **7 h 55** |

> The booklet's last page carries a detailed *"Détail de l'organisation de l'épreuve"* per modality (study-case format, paper + digital dossier, jury timing). Reproduce that full text as reference/help content (Appendix C) — the PDF page is the source.

## Appendix C — Embedded Help Content Map (booklet → app)

| Help content (from the booklet) | Placement in the app |
|---|---|
| **Objectives of the alternance** (5 bullets) | Dashboard intro + Guide page |
| **"Mode d'emploi du livret"** | Dashboard help + Guide page |
| **Synoptic view** (3 CCP → 10 competencies) | Guide page; tooltip on each CCP section |
| **"Rappel du format"** per dossier (CCP1 16–24 p / 18–24 slides; CCP3 12–18 p / 12–18 slides) | Info-icon at the top of each dossier form |
| **"Aide à la formulation de la problématique"** (guiding questions per part) | Info-icon / help on the problematique form |
| **Problematic formulation template** | Placeholder + tooltip under "Problématique retenue" |
| **Exam-procedure detail** (modalities, durations, organization) | Guide page |
| **"Who fills what"** role guide, **FAQ**, **contact/support** *(added, not in booklet)* | Guide page |

## Appendix D — Source-Document Inconsistencies & Corrections

**Decision (✅):** *correct, but each fix is listed for approval.* Apply the corrected values:

1. **Title naming.** "Responsable… (REM)" (last page) → use **"Manager d'Établissement Marchand (MEM)"** consistently; keep **REM** only as the référentiel name.
2. **"Evaluation CCP 2" heading.** Wrong title *"Contribuer aux orientations stratégiques…"* → correct **"Développer la dynamique commerciale de son périmètre au sein de l'établissement marchand"**.
3. **Transversal-activities signature.** Labelled *"Commentaire du formateur"* but signature says *"tuteur"* → use **trainer** for both (section is trainer-owned).
4. **Header typos** (cosmetic): e.g. "…SON PERIMETRE **SU** SEIN…" → "**AU** SEIN". Clean up copy.
5. **Page-number artifacts** (cosmetic): "sur 15" on a 14-page PDF with jumps — Word field artifact; **no content missing**. Ignore.

## Appendix E — Visual / Branding Reference (approximate, from the PDF)

- **Section headers:** deep navy blue (~`#1F3864`), white text.
- **Sub-section bands:** pale blue (~`#D6E0F0`), navy text.
- **Accents:** mid-blue (~`#2E75B6`) for module numbers (M1–M10) and checkboxes.
- **Free-text "Problématique retenue" box:** pale cream (~`#FDF6DD`).
- **Logo:** *ICFa — Atlantique Formation, Saint-Nazaire* ("Institut de conseil, de formation et d'apprentissage").
- **Typeface:** clean sans-serif (Calibri-like).
- **Legal footer:** SAS ICF Atlantique Formation St Nazaire — ZAC de Grandchamps, 5 avenue Barbara, 44570 TRIGNAC — Tél 02.40.01.92.51 — SIRET 538 065 624 00024 — Code APE 8559A — N° déclaration 524406454 44 — N° UAI 0442904T — www.icf-atlantique-stnazaire.com.
