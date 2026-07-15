# Livret de Suivi MEM — Project Summary

A one-page orientation to the project: what it is, where it came from, what was decided, and what to build. Detailed requirements live in [REQUIREMENTS.md](REQUIREMENTS.md); open items in [QUESTIONS.md](QUESTIONS.md).

---

## 1. What we are building

An **online, multi-role web application** that replaces a paper training booklet (*"Livret de suivi de formation"*) with a **living digital livret** that four kinds of users fill in collaboratively over the course of a work-study program.

- **Client / context:** ICF Atlantique Formation (Saint-Nazaire).
- **Program:** professional title **Manager d'Établissement Marchand (MEM)**, RNCP **Level 5**.
- **Structure of a livret:** 3 activity blocks (CCP) → 10 competencies (M1–M10), plus behavior grids, company-activity logs, transversal modules, review meetings, and a final competency assessment.
- **Volume:** ~**50 livrets/year**, up to **4 people each**, **multiple cohorts over multiple years**.

The livret is a **collaborative, progressively-completed form**, not a static PDF: the apprentice writes their parts, the tutor evaluates the company side, the trainer evaluates the center side, and administration oversees — each with **individual password access** and seeing **only their own livret(s)**.

---

## 2. Source documents (what was analyzed)

| File | Language | What it is |
|------|----------|------------|
| `Livret de suivi MEM 2026 Majeur.docx` / **`.pdf`** (14 pp.) | French | **The paper booklet itself** — the authoritative source for every section, grid, and field to reproduce. The **PDF is the clearer, layout-faithful reference** used to verify the structure and to build the forms. |
| `Conversatie_LivretMEM_Romana.docx` / **`.pdf`** | Romanian | **A consultation transcript** — a prior Q&A that pinned down the vision, scale, roles, and constraints. |

> The booklet was **verified page-by-page from the PDF**. The PDFs are the visual/layout reference for the build, and their instructional text is **reused as in-app help** (see below).

### Key facts established in the Romanian consultation
- The document must be **online**, accessed by **individual password**, for apprentices, tutors, trainers, and administration.
- It is a **living document** filled by people in **different roles** — not a document to merely consult.
- **Each role fills its own sections directly online** (real interactive forms, not a PDF).
- Scale: **~50 livrets/year × 4 people**, renewed yearly ⇒ account/password management **at scale**.
- A **PDF export for the jury** at the end of training is required.

---

## 3. Technical approach

Built **from scratch as a custom application**, developed and run locally on **XAMPP**:

| Concern | Decision |
|---------|----------|
| Language / runtime | **PHP 8.2**, **no framework** |
| Database | **MySQL** |
| Front end | **TailwindCSS** + **jQuery** |
| Dependencies | **Composer** |
| Local environment | **XAMPP** (Apache + PHP 8.2 + MySQL) |
| Config / portability | **`.env`** file so the app moves between environments easily |

Going custom gives full control over the exact booklet layout, per-role field permissions, and PDF-export fidelity — matched to the ~50×4-users/year scale. The functional intent from the source documents (roles, scale, interactive per-role forms, privacy isolation, PDF export) is preserved; the development-process narrative in those documents is ignored.

---

## 4. Roles at a glance

| Role (FR) | Fills | Sees |
|-----------|-------|------|
| **Apprenant·e** (apprentice) | Company-activity descriptions; problem-framing dossiers (context + problematic); own signatures | Own livret only |
| **Tuteur·rice** (tutor) | Behavior/aptitude grid; company-activity comments; dossier validation; final eval (tutor column) | Own apprentices' livrets |
| **Formateur·rice** (trainer) | CCP evaluations & % acquisition; transversal modules; dossier validation; final eval (trainer column) | Assigned livrets |
| **Administration** | Accounts, livret creation, role assignment, cohorts, exports | Everything |

Exact field-by-field authorship and input types are in [REQUIREMENTS.md §3.9](REQUIREMENTS.md); the full permissions matrix is in §2.4. (All authorship questions are resolved.)

---

## 5. Anatomy of a livret (sections)

1. **Identity / cover** — apprentice, company, tutor, contract.
2. **Reference content** *(static)* — objectives, how-to-use, synoptic view, exam procedure.
3. **Tutor aptitude & behavior grid** — 3 moments × 3 levels.
4. **Per CCP (×3)** — competency log, CCP evaluation (comment / % / signatures), and — for CCP 1 & 3 — a **problem-framing dossier** with tutor & trainer validation.
5. **Company activities** — per CCP, activities + means + tutor comment.
6. **Transversal activities** — BAT 1–5, acquired/not-acquired + trainer comment.
7. **End-of-training competency evaluation** — 10 competencies × trainer/tutor A-NA + global comments.
8. **Review meetings** — start / mid / end, with signatures of all three.

Static vs. dynamic split matters: reference sections (objectives, synoptic view, guiding-question tables, exam procedure) are **seed content**; everything else is **per-livret data**. That same reference content is **reused as contextual in-app help** next to the relevant forms (explicit client request — see [REQUIREMENTS.md Appendix C](REQUIREMENTS.md)).

---

## 6. Data model

The full MySQL schema lives in [PLAN.md §4](PLAN.md). In short:

- **users**, **promotions** (cohorts), and **livrets** — the latter with **direct** apprentice/tutor/trainer foreign keys (exactly one of each per livret, per the confirmed model).
- **Seeded reference catalogs** — competencies (M1–M10), behavior criteria, BAT modules.
- **One `livret_*` table per section** (S0–S7) for the filled-in data.
- **`validations`** — timestamped signing + block locking.
- **`audit_log`** — full change history.

---

## 7. Current repository state

Scaffolded and documented: `.env` / `.env.example`, `composer.json` (PHP ^8.2), `.gitignore`, `README.md`, plus `REQUIREMENTS.md` (build-ready spec), `PLAN.md` (architecture + schema + milestones), `SUMMARY.md`, `QUESTIONS.md` (all answered). Source docs present in **both `.docx` and `.pdf`**. **Phase 0 (skeleton) is built, verified, and committed** (`ac1f50d`, 2026-07-15) — bootable PHP app at `/libre/public`. Phase status is tracked in [PLAN.md §7](PLAN.md).

## 8. Next steps

Discovery, spec, plan, and **Phase 0 (skeleton)** are complete. The build follows the phased milestones in [PLAN.md §7](PLAN.md), where each phase's status is marked. Next is the **MVP** vertical slice, beginning with **Phase 1 — Auth** (login + email invite/set-password).

> Phase 0 done and verified 2026-07-15; Phase 1 (Auth) is next.
