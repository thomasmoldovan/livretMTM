# Livret de Suivi MEM — Functional Requirements

> **Status:** Draft derived from source documents (French booklet + Romanian consultation), **verified page-by-page against the PDF renders** of the booklet.
> Some role/field assignments are interpretations and are flagged. Open items are in [QUESTIONS.md](QUESTIONS.md).
> **Scope note:** This document captures the **functional** requirements only. The system is built **from scratch as a custom PHP 8.2 application** (no framework), developed and run on **XAMPP** locally (see [SUMMARY.md](SUMMARY.md)).
> **Source of truth for layout:** the PDFs (`Livret de suivi MEM 2026 Majeur.pdf`, 14 pages; `Conversatie_LivretMEM_Romana.pdf`) are the **authoritative visual/layout reference** when building the forms. Their instructional content is **also reused as in-app help** (see §4.9 and Appendix C).
> **Naming:** the booklet mixes "**Manager** d'Établissement Marchand (**MEM**)" (cover/body) with "**Responsable** d'Établissement Marchand (**REM**)" (last page & référentiel name). Standardize the UI on **MEM**; treat **REM** as the reference-framework label only. See Appendix D.

---

## 1. Purpose

Digitize the paper *"Livret de suivi de formation"* into a living, online, multi-user web application.

The livret tracks the progressive acquisition of competencies for the professional title:
- **Title:** Manager d'Établissement Marchand (MEM)
- **Level:** 5 (French RNCP), reference framework **REM** (Référentiel Emploi MEM)
- **Provider:** ICF Atlantique Formation — Saint-Nazaire
- **Structure:** 3 activity blocks (CCP) → 10 professional competencies (modules M1–M10)

The livret is **not a document to consult** — it is **filled in collaboratively** by up to 4 people with different roles, over the whole duration of a work-study (alternance) training program.

---

## 2. Users & Roles

Exactly **four roles**. Each livret is shared by **up to 4 people** (one per role).

| Role | FR label | Who they are | Core rights |
|------|----------|--------------|-------------|
| **Apprentice** | Apprenant·e | The learner/student | Fills their own sections; reads the whole of *their* livret only |
| **Tutor** | Tuteur·rice | Company mentor | Evaluates & signs company-side sections; reads the livrets of their apprentice(s) |
| **Trainer** | Formateur·rice | Training-center instructor | Evaluates & signs center-side sections; reads the livrets they are assigned to |
| **Administration** | Administration | School staff / super-user | Creates livrets, manages accounts, assigns people, oversees everything, exports PDFs |

### 2.1 Role relationships (data-model implications)

- **Apprentice ↔ Livret:** 1 : 1 (each apprentice owns exactly one livret).
- **Tutor ↔ Livret:** 1 : many (a tutor may mentor several apprentices).
- **Trainer ↔ Livret:** 1 : many (a trainer follows many apprentices).
- **Administration:** global — sees and manages all livrets.

### 2.2 Access-control rules

- Login is **individual and password-protected**. No anonymous access.
- **Privacy isolation:** an apprentice sees only their own livret; a tutor/trainer sees only the livrets they are linked to. No user may see another apprentice's livret unless explicitly assigned.
- **Field-level authoring:** each role can **edit only its own sections/fields**; all linked users can **read** the whole livret (subject to the privacy rule above).
- **Administration** can read/manage everything (account CRUD, livret CRUD, assignments, export).

### 2.3 Scale

- ~**50 livrets per year**.
- Up to **4 people per livret**.
- **Multiple cohorts across multiple years** (promotions) — the system must support several concurrent/archived years.
- Trainers and administration recur across many livrets, so **unique accounts ≈ 100+/year, accumulating** over years. Account/password management must work **at scale** (no hand-crafted per-person setup).

---

## 3. The Livret — Content & Sections

The livret reproduces the booklet's sections. Below, each section notes **[STATIC]** (identical reference content for all livrets, read-only) or **[DYNAMIC]** (filled per livret), plus a best-effort **Author** (who edits) and **Reader** (who sees). Uncertain author assignments are marked **(?)** and listed in [QUESTIONS.md](QUESTIONS.md).

### S0 — Identity / Cover  `[DYNAMIC]`
Fields: apprentice first & last name, **Company** (Entreprise), **Tutor** name, **Contract** type.
- **Author:** Administration (on creation) — apprentice may confirm. **Reader:** all linked.

### S1 — Reference / Onboarding content  `[STATIC]`
- Training-center identity block (ICF Atlantique Formation, address, phone, site).
- **Objectives of the alternance** (5 bullet points: acquire knowledge, develop competencies, guide toward employment, foster integration, support the learner's success).
- **How to use the livret** (explains: links learner–company–center; 3 activity blocks & 10 competencies; center-training evaluated by trainer; company-training evaluated by tutor; at the end, made available to the jury).
- **Synoptic view of the job type** — the CCP → competency mapping table (see Appendix A).
- **Reader:** all. **Author:** none (system/seed content).

### S2 — Tutor Evaluation: Professional Aptitudes & Behaviors  `[DYNAMIC]`
A grid evaluated at **3 moments** — *Début / En cours / Fin de formation* — each with **3 levels**: `-`, `-/+`, `+`.
Criteria groups:
- **General behavior:** punctuality; suitable professional dress; clarity of expression / adapted language; politeness with clients, colleagues, hierarchy.
- **Teamwork:** respect of instructions; integration in the team; ability to work in a team.
- **Professional qualities:** initiative; discretion/confidentiality; respect of safety rules; sense of organization; curiosity/open-mindedness; adaptability; speed of comprehension; dynamism; self-control; acceptance of remarks.
- Each of the 3 moments captured **Date / Name / Signature** ("Renseigné par").
- **Author:** Tutor. **Reader:** all linked.

### S3 — Per Activity Block (CCP 1, CCP 2, CCP 3)  `[DYNAMIC]`
For **each** of the three CCPs:

**S3a — Competency evaluation log** — rows for the CCP's modules (CCP1 → M1–M4, CCP2 → M5–M7, CCP3 → M8–M10), each with a **Date** and an evaluation note field.
- **Author:** Trainer (?). **Reader:** all linked.

**S3b — CCP evaluation** — **Date**, **Trainer's comments + signature**, **% acquisition**, **Tutor's signature**.
- **Author:** Trainer (comment, %, signature) + Tutor (signature). **Reader:** all linked.

**S3c — Problem-framing dossier (Document de cadrage de la problématique)** — **only CCP 1 and CCP 3** (CCP 2 is assessed by a practical exam, no dossier):
- Format reminder `[STATIC]` (CCP1: written doc 16–24 pages + slideshow 18–24 slides; CCP3: 12–18 pages + 12–18 slides).
- **1. Context presentation** — free-text box. *Author: Apprentice.*
- **2. Help formulating the problem** — reference table of guiding questions per part `[STATIC]`.
- **3. Retained problematic** — free-text box (template: *"Comment / Dans quelle mesure … permet(tra) de … afin de … ?"*). *Author: Apprentice.*
- **4. Validation** — Tutor opinion (Favorable / To adjust / Unfavorable) + remarks + date/signature; Trainer opinion (same) + remarks + date/signature. *Authors: Tutor and Trainer.*

### S4 — Company Activities (per CCP)  `[DYNAMIC]`
For each CCP (1, 2, 3): a table of **Activities carried out in company** (linked to that CCP) + **Periods / means mobilized** (~4 rows), then a **Tutor comment + signature**.
- **Author:** Apprentice describes activities (?) + Tutor comments & signs. **Reader:** all linked.

### S5 — Transversal Activities (BAT 1–5)  `[DYNAMIC]`
Five cross-cutting modules, each with **Date**, **objective**, and **Acquired / Not acquired**:
- BAT 1 — Sustainable development in daily management (QHSE approach)
- BAT 2 — Professional & interpersonal communication
- BAT 3 — IT tools
- BAT 4 — Prevention, health at work
- BAT 5 — Preparation for the professional title & job search
- Plus a **Trainer comment + signature**.
- **Author:** Trainer. **Reader:** all linked.

### S6 — End-of-Training Competency Evaluation  `[DYNAMIC]`
Grid of **all 10 competencies** × two evaluators: **Trainer (Acquired / Not Acquired)** and **Tutor (Acquired / Not Acquired)**.
Plus **global training comments**: one from Trainer (+ signature) and one from Tutor (+ signature).
- **Author:** Trainer (his column + comment) + Tutor (his column + comment). **Reader:** all linked.

### S7 — Review Meetings (Entretiens-bilan)  `[DYNAMIC]`
Three meetings — **Début / Mi-parcours / Fin de formation** — each with **Date**, **Assessment of the elapsed period**, **Action plan for the next period**, and signatures of **Tutor, Trainer, and Apprentice**.
- **Author:** jointly (text authored by trainer/tutor (?)); signed by all three. **Reader:** all linked.

### S8 — Title Exam Procedure (Déroulement de l'épreuve)  `[STATIC]`
Reference table of exam modalities, competencies assessed, and durations (see Appendix B). Read-only for all.

---

## 4. Cross-Cutting Features

1. **Authentication** — individual email + password login; password reset; session management; secure password hashing.
2. **Role-based authorization** — enforce section/field edit rights and livret visibility per §2.2.
3. **Signatures / validations** — the paper "signatures" become **electronic validations**: an action that records *who + role + timestamp* and locks that block. (Handwritten/drawn e-signature is a possible upgrade — see [QUESTIONS.md](QUESTIONS.md).)
4. **Progressive completion** — the livret is filled over months; partial saves per section; each user can return and continue.
5. **PDF export** — generate a **complete PDF of the finished livret for the jury** at end of training (must faithfully render all filled sections, grids, and validations).
6. **Cohort / year management** — group livrets by promotion/year; archive past years; support multiple concurrent years.
7. **Account management (admin)** — create/deactivate accounts, assign the 4 roles to a livret, reset passwords.
8. **Progress visibility** — a role should see what is still pending for them (nice-to-have; confirm).
9. **Contextual / embedded help** *(explicit client request)* — the booklet's instructional content is surfaced **inside the app pages as help for users**, next to the relevant form (not only as a separate document). Sources include: the objectives, the "how to use the livret" text, the synoptic CCP→competency view, the per-dossier **format reminders**, the **"aide à la formulation de la problématique"** guiding questions, the problematic **formulation template**, and the **exam-procedure** detail. Full mapping in **Appendix C**. Format (tooltip / side panel / collapsible box / dedicated guide page) is an open question — see [QUESTIONS.md](QUESTIONS.md).
10. **Visual fidelity** — forms should reproduce the booklet's structure and grids closely (the PDF is the reference), and follow ICF branding (**Appendix E**).

---

## 5. Non-Functional Requirements

- **Stack:** PHP **8.2**, **no framework**; **MySQL**; **TailwindCSS** + **jQuery** front end; **Composer** for dependencies.
- **Portability:** all environment config via a **`.env`** file (already scaffolded) so the app can move between hosts without code changes.
- **Language:** end users are **French** — the **UI must be in French** (confirm; source material is French).
- **Security & privacy:** holds **personal training data on EU citizens → GDPR applies**. Requires hashed passwords, CSRF protection, authorization checks on every request, session hardening, and a data-retention/deletion policy.
- **Environment:** developed and run locally on **XAMPP** (Apache + PHP 8.2 + MySQL). Production deployment needs a **PHP 8.2 + MySQL** host; target environment to be confirmed (see [QUESTIONS.md](QUESTIONS.md)).
- **Scale/perf:** modest (tens of concurrent users, ~50 livrets/year) — no heavy scaling concerns, but must remain responsive and reliable.
- **Browser support:** modern evergreen browsers; usable on tablet/desktop (tutors may fill from the company).

---

## 6. Out of Scope

- Anything about the *development-process* narrative in the source documents.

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

> The booklet's last page carries a detailed *"Détail de l'organisation de l'épreuve"* for each modality (study-case format, paper + digital dossier, jury timing breakdowns, etc.). Reproduce that full text as **reference/help content** (Appendix C) — the PDF page is the source.

## Appendix C — Embedded Help Content Map (booklet → app)

Which instructional content from the booklet is surfaced as in-app help, and where:

| Help content (from the booklet) | Suggested placement in the app |
|---|---|
| **Objectives of the alternance** (5 bullets) | Livret dashboard / welcome intro |
| **"Mode d'emploi du livret"** (roles; center-eval by trainer, company-eval by tutor; end-of-training jury use) | Onboarding text / help panel on the dashboard |
| **Synoptic view** (3 CCP → 10 competencies) | Reference tab; contextual header on each CCP section |
| **"Rappel du format"** per dossier (CCP1: 16–24 pages + 18–24 slides; CCP3: 12–18 pages + 12–18 slides) | Help box at the top of each problem-framing (dossier) form |
| **"Aide à la formulation de la problématique"** — guiding questions per part | Side panel / collapsible help on the problematique form |
| **Problematic formulation template** (*"Comment / Dans quelle mesure … permet(tra) de … afin de … ?"*) | Placeholder / help under the "Problématique retenue" field |
| **Exam-procedure detail** (modalities, durations, organization) | Reference/help page — what the whole training builds toward |

## Appendix D — Source-Document Inconsistencies & Corrections

Discovered when verifying against the PDF. The app should use the **corrected** values (confirm with client — [QUESTIONS.md](QUESTIONS.md)):

1. **Title naming.** Cover/body: "Manager d'Établissement Marchand (MEM)"; last page header: "Responsable d'Établissement Marchand (REM)". → Use **MEM** consistently in the UI; keep **REM** only as the référentiel name.
2. **"Evaluation CCP 2" wrong heading.** Shows *"Contribuer aux orientations stratégiques de l'enseigne et optimiser la performance économique de l'établissement marchand"* instead of the real CCP 2 title *"Développer la dynamique commerciale de son périmètre…"*. → Use the correct CCP 2 title.
3. **Transversal-activities signature mismatch.** Labelled *"Commentaire du formateur"* but the signature line reads *"Signature du tuteur :"*. The section is trainer-owned. → Use **trainer** for both comment and signature.
4. **Header typos** (cosmetic): e.g. "CCP2 — … **SU** SEIN" (should be "AU SEIN"). → Clean up copy.
5. **Page-number artifacts** (cosmetic): footer says "sur 15" though the PDF is 14 pages, and the sequence jumps (2 → 5 → … → "16 sur 15"). This is a Word page-field artifact; **no content is missing** (verified against the .docx body). → Ignore.

## Appendix E — Visual / Branding Reference (approximate, from the PDF)

For the UI design phase (colors eyeballed from the render — treat as starting points):

- **Section headers:** deep navy blue (~`#1F3864`), white text — one per major section.
- **Sub-section bands:** pale blue (~`#D6E0F0`), navy text.
- **Accents:** mid-blue (~`#2E75B6`) for module numbers (M1–M10) and checkboxes.
- **Free-text "Problématique retenue" box:** highlighted pale cream (~`#FDF6DD`).
- **Logo:** *ICFa — Atlantique Formation, Saint-Nazaire* (tagline: "Institut de conseil, de formation et d'apprentissage").
- **Typeface:** clean sans-serif (Calibri-like).
- **Legal footer (reference data):** SAS ICF Atlantique Formation St Nazaire — ZAC de Grandchamps, 5 avenue Barbara, 44570 TRIGNAC — Tél 02.40.01.92.51 — SIRET 538 065 624 00024 — Code APE 8559A — N° déclaration 524406454 44 — N° UAI 0442904T — www.icf-atlantique-stnazaire.com.
