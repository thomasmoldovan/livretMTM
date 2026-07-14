# Open Questions

Answers to these will sharpen the requirements before we design the schema and plan the build. Grouped by theme; the most important are marked ⭐. Answered items are marked **✅** inline with the date.

---

## A. Roles & field authorship (⭐ most impactful)

The booklet shows *what* is filled but not always *who* fills it. My best interpretation is in [REQUIREMENTS.md §3](REQUIREMENTS.md); please confirm or correct:

1. ⭐ **Identity/cover (S0)** — who enters apprentice name, company, tutor, contract: **Administration** on creation, or the apprentice?
   - ✅ **Answer (2026-07-14): Administration** enters identity and links the 4 accounts when creating the livret.
2. ⭐ **Company activities (S4)** — does the **apprentice** describe the activities carried out and the **tutor** only comments/signs, or does the **tutor** write everything?
   - ✅ **Answer (2026-07-14): Both co-edit** the activity rows (apprentice + tutor); the **tutor** comments and signs.
3. **CCP competency log dates (S3a)** — filled by the **trainer** (evaluation dates at the center)? Or jointly?
   - ✅ **Answer (2026-07-14): Trainer** records the evaluation dates/notes.
4. **Review meetings (S7)** — who writes the "assessment" and "action plan" text (trainer? jointly during the meeting?)? All three then sign — correct?
   - ✅ **Answer (2026-07-14): Trainer writes** the text; **tutor + trainer + apprentice all sign.**
5. **Can Administration edit/override any section**, or is it strictly management (accounts, assignments, export) with read-only on content?
   - ✅ **Answer (2026-07-14): Manage + edit any section** — admin can fill/fix any field in addition to management.
6. Is the mapping **one tutor + one trainer per livret**, or can there be several of a kind on a single livret?
   - ✅ **Answer (2026-07-14): One tutor + one trainer** per livret (plus the apprentice and admin).

## B. Signatures & validation (⭐)

7. ⭐ The paper booklet is full of **signatures**. Online, is a **timestamped electronic validation** (records name + role + date, locks the block) sufficient, or do you need a **drawn/handwritten e-signature** (signature pad) — or a legally-qualified e-signature?
   - ✅ **Answer (2026-07-14): Timestamped validation** — a "Validate" action records name + role + date and locks the block. No drawn/qualified e-signature.
8. Once a section is **validated/signed**, should it become **locked** (read-only) unless an admin reopens it?
   - ✅ **Answer (2026-07-14): Locked** (read-only) after validation; **only an admin can reopen** it.
9. Do you need an **audit trail** (who changed what, when)?
   - ✅ **Answer (2026-07-14): Full change history** — log every field change (who, old→new value, when). Implies a dedicated history/audit table.

## C. Language & localization (⭐)

10. ⭐ The UI language: **French only** (end users are French)? The source is French; please confirm we build the interface in French. (These docs are in English for our working convenience.)
    - ✅ **Answer (2026-07-14): French only.** UI, labels, and help text all in French.
11. Should stored content (labels, static text) be **hard-coded French** or run through a light translation layer for possible future languages?
    - ✅ **Answer (2026-07-14): i18n-ready structure** — central, keyed French strings file; French-only now but extensible to another language later with minimal rework.

## D. Hosting & deployment (⭐)

12. ⭐ **Production hosting:** development is on **XAMPP localhost** (PHP 8.2 + MySQL). For go-live, do you already have a **PHP 8.2 + MySQL** host, or is that still to arrange? Any preference (shared host, VPS, subdomain of the school's domain)?
    - ✅ **Answer (2026-07-14): Not decided yet** — build **host-agnostic** (PHP 8.2 + MySQL + `.env`); choose the host later.
13. Should the app simply be **linked from the school's existing website** (a plain outbound link, no integration needed)? (Assumed yes.)
    - ✅ **Assumed default (2026-07-14):** Yes — plain outbound link, no integration. (Flag if not.)
14. Required **PHP version and extensions** available on the target host (PHP 8.2, PDO/MySQLi, mbstring, etc.)?
    - ✅ **Assumed default (2026-07-14):** Target host provides **PHP 8.2 + PDO/MySQLi + mbstring + GD** (GD/DomPDF for PDF export); confirm when the host is chosen.

## E. PDF export

15. Should the PDF **mirror the original booklet layout** faithfully (page for page), or is a clean digital rendering acceptable?
    - ✅ **Answer (2026-07-14):** Faithful **branding** (ICF color scheme + fonts) but a modern **TailwindCSS** UI with small components — not strict page-for-page. Applies to both the app UI and the exported PDF.
16. Is PDF export **admin-only**, or can each role export their own livret? Export **only when complete**, or at any time (draft watermark)?
    - ✅ **Answer (2026-07-14): Admin only.** 'DRAFT' watermark until the livret is complete; clean PDF once finalized.
17. Should signatures/validations appear in the PDF (name + date + "validé le …")?
    - ✅ **Answer (2026-07-14): Yes** — "Validé par [Name] ([role]) le [date]" in each signature spot.

## F. Livret lifecycle & data

18. What **statuses** does a livret move through (e.g., Draft → In progress → Completed → Archived)? Any locking at "Completed"?
    - ✅ **Answer (2026-07-14): Draft → In progress → Completed → Archived.** 'Completed' locks editing (except admin); 'Archived' hides from active lists but stays viewable/exportable.
19. **Cohorts/promotions:** how do you identify a year/group (label, start/end dates)? Should past cohorts be **archived** but still viewable/exportable?
    - ✅ **Answer (2026-07-14):** Cohort = **label + year + start/end dates** (e.g. "MEM 2026"); past cohorts **archived** but viewable/exportable.
20. **Data retention (GDPR):** how long are livrets kept after training ends, and what is the deletion/anonymization policy?
    - ✅ **Answer (2026-07-14): Admin-controlled deletion** — retained/archived indefinitely; admin deletes/anonymizes manually. Formal retention policy to be documented later.
21. Do apprentices/tutors need a **self-service password reset by email**, or does administration reset passwords?
    - ✅ **Answer (2026-07-14): Self-service email reset** ('forgot password' link). Admin can also reset on request.

## G. CCP-specific structure (to confirm the model)

22. Confirm the **problem-framing dossier exists only for CCP 1 and CCP 3** (CCP 2 is assessed by the practical exam), as the booklet indicates.
    - ✅ **Answer (2026-07-14): Confirmed — CCP 1 & 3 only.**
23. The **behavior grid (S2)** and **review meetings (S7)** each have 3 moments (start/during/end). Are these **fixed three** entries, or should the app allow adding more?
    - ✅ **Answer (2026-07-14): Fixed three** (start / during / end).
24. **% acquisition (S3b)** — free numeric 0–100 entered by the trainer, or chosen from preset steps?
    - ✅ **Answer (2026-07-14): Free number 0–100**, entered by the trainer.

## H. Notifications & workflow (nice-to-have)

25. Do you want **email notifications** (e.g., "your apprentice submitted a dossier; please validate") or reminders for pending sections? Or is in-app only enough for v1?
    - ✅ **Answer (2026-07-14): In-app only for v1** (pending items shown on login); email can come later.
26. Any need for a **dashboard** per role showing what is pending/overdue?
    - ✅ **Answer (2026-07-14): Yes** — per-role dashboard listing the user's livret(s) and pending actions.

## I. Miscellaneous

27. The `README.md` referenced a non-existent `DISCUSSION.md`; **already updated** it to point to `REQUIREMENTS.md` / `SUMMARY.md` / `QUESTIONS.md`. Flag if you'd prefer different names.
28. Any **branding** constraints beyond the booklet? (Captured the navy/pale-blue palette + ICF logo in [REQUIREMENTS.md Appendix E](REQUIREMENTS.md) — confirm or provide official brand colors/logo assets.)
    - ✅ **Answer (2026-07-14): Derive from the booklet** (logo + navy/blue palette + fonts) for now; official assets may be swapped in later.
29. Is there an **existing data set** (current apprentices/tutors) to import for the first cohort, or do we start empty?
    - ✅ **Answer (2026-07-14): Start empty** — admin creates accounts/livrets in-app (bulk import not needed for v1).

## J. Embedded help content (⭐ — from your latest note)

You asked to *"add info from the docs inside the pages, as help for users."* [REQUIREMENTS.md Appendix C](REQUIREMENTS.md) maps which booklet content goes where. To finalize:

30. ⭐ **Format of the help:** inline **tooltips/info-icons**, a **collapsible box** at the top of each form, a persistent **side panel**, and/or a **dedicated "Guide" page**? (Could be a mix.)
    - ✅ **Answer (2026-07-14): Info-icon tooltips** — small (i) icons next to fields/sections that reveal the booklet guidance on hover/tap.
31. Should the **static reference pages** (objectives, "mode d'emploi", synoptic view, exam procedure) be reproduced **verbatim** as a browsable *Guide/Reference* section, in addition to contextual snippets?
    - ✅ **Answer (2026-07-14): Yes** — add a browsable **Guide page** in addition to the info-icon tooltips.
32. Is the help identical for all roles, or **role-specific** (e.g., the apprentice sees "how to write the problematique", the tutor sees "how to evaluate")?
    - ✅ **Answer (2026-07-14): Role-specific where useful** (shared text elsewhere).
33. Any **extra help text** you want that isn't in the booklet (FAQs, "who fills what", contact/support)?
    - ✅ **Answer (2026-07-14): Yes** — a **'Who fills what'** role guide, a **Contact/support** line, and an **FAQ** page.

## K. Source-document corrections to confirm (⭐)

Found when verifying against the PDF (details in [REQUIREMENTS.md Appendix D](REQUIREMENTS.md)). Please confirm we should use the **corrected** values in the app:

34. ⭐ **Title:** standardize on **"Manager d'Établissement Marchand (MEM)"** and use **"REM"** only as the référentiel name? (The last page says "Responsable… (REM)".)
    - ✅ **Answer (2026-07-14):** Correct it — pending your approval of the list (see #37).
35. **CCP 2 evaluation heading** currently shows the wrong activity title — use the correct *"Développer la dynamique commerciale de son périmètre…"*?
    - ✅ **Answer (2026-07-14):** Correct it — pending your approval of the list (see #37).
36. **Transversal activities** — the section is trainer-owned but the signature line says "tuteur"; use **trainer** for both the comment and the signature?
    - ✅ **Answer (2026-07-14):** Correct it — pending your approval of the list (see #37).
37. Generally: should the app **silently correct** these source typos, or reproduce the booklet **as-is** (e.g., for consistency with an official document the jury expects)?
    - ✅ **Answer (2026-07-14): Correct, but list each fix for approval.** Proposed list in chat and in [REQUIREMENTS.md Appendix D](REQUIREMENTS.md); apply once approved.

## L. MVP kickoff (answered 2026-07-14)

38. ⭐ **MVP scope** — the first end-to-end slice?
    - ✅ **Answer: Thin vertical slice** — login + admin creates a livret + 2–3 representative section forms (identity, behavior grid, one CCP evaluation) with save + role-gated view. Proves the architecture. Defers PDF, audit, help/Guide, cohorts.
39. ⭐ **Initial credentials** — how do users get their first login?
    - ✅ **Answer: Email invite + set-password link** — admin creates the account; the user sets their own password via an emailed link (same token mechanism as the forgot-password reset).
40. **File uploads** — store the dossier/diaporama/supporting files in the app?
    - ✅ **Answer: No file uploads** — structured fields only; the full dossier & slides live outside the app. (Deferred; may add later.)
