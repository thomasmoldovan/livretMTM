# Open Questions

Answers to these will sharpen the requirements before we design the schema and plan the build. Grouped by theme; the most important are marked ⭐.

---

## A. Roles & field authorship (⭐ most impactful)

The booklet shows *what* is filled but not always *who* fills it. My best interpretation is in [REQUIREMENTS.md §3](REQUIREMENTS.md); please confirm or correct:

1. ⭐ **Identity/cover (S0)** — who enters apprentice name, company, tutor, contract: **Administration** on creation, or the apprentice? 
2. ⭐ **Company activities (S4)** — does the **apprentice** describe the activities carried out and the **tutor** only comments/signs, or does the **tutor** write everything?
3. **CCP competency log dates (S3a)** — filled by the **trainer** (evaluation dates at the center)? Or jointly?
4. **Review meetings (S7)** — who writes the "assessment" and "action plan" text (trainer? jointly during the meeting?)? All three then sign — correct?
5. **Can Administration edit/override any section**, or is it strictly management (accounts, assignments, export) with read-only on content?
6. Is the mapping **one tutor + one trainer per livret**, or can there be several of a kind on a single livret?

## B. Signatures & validation (⭐)

7. ⭐ The paper booklet is full of **signatures**. Online, is a **timestamped electronic validation** (records name + role + date, locks the block) sufficient, or do you need a **drawn/handwritten e-signature** (signature pad) — or a legally-qualified e-signature?
8. Once a section is **validated/signed**, should it become **locked** (read-only) unless an admin reopens it?
9. Do you need an **audit trail** (who changed what, when)?

## C. Language & localization (⭐)

10. ⭐ The UI language: **French only** (end users are French)? The source is French; please confirm we build the interface in French. (These docs are in English for our working convenience.)
11. Should stored content (labels, static text) be **hard-coded French** or run through a light translation layer for possible future languages?

## D. Hosting & deployment (⭐)

12. ⭐ **Production hosting:** development is on **XAMPP localhost** (PHP 8.2 + MySQL). For go-live, do you already have a **PHP 8.2 + MySQL** host, or is that still to arrange? Any preference (shared host, VPS, subdomain of the school's domain)?
13. Should the app simply be **linked from the school's existing website** (a plain outbound link, no integration needed)? (Assumed yes.)
14. Required **PHP version and extensions** available on the target host (PHP 8.2, PDO/MySQLi, mbstring, etc.)?

## E. PDF export

15. Should the PDF **mirror the original booklet layout** faithfully (page for page), or is a clean digital rendering acceptable?
16. Is PDF export **admin-only**, or can each role export their own livret? Export **only when complete**, or at any time (draft watermark)?
17. Should signatures/validations appear in the PDF (name + date + "validé le …")?

## F. Livret lifecycle & data

18. What **statuses** does a livret move through (e.g., Draft → In progress → Completed → Archived)? Any locking at "Completed"?
19. **Cohorts/promotions:** how do you identify a year/group (label, start/end dates)? Should past cohorts be **archived** but still viewable/exportable?
20. **Data retention (GDPR):** how long are livrets kept after training ends, and what is the deletion/anonymization policy?
21. Do apprentices/tutors need a **self-service password reset by email**, or does administration reset passwords?

## G. CCP-specific structure (to confirm the model)

22. Confirm the **problem-framing dossier exists only for CCP 1 and CCP 3** (CCP 2 is assessed by the practical exam), as the booklet indicates.
23. The **behavior grid (S2)** and **review meetings (S7)** each have 3 moments (start/during/end). Are these **fixed three** entries, or should the app allow adding more?
24. **% acquisition (S3b)** — free numeric 0–100 entered by the trainer, or chosen from preset steps?

## H. Notifications & workflow (nice-to-have)

25. Do you want **email notifications** (e.g., "your apprentice submitted a dossier; please validate") or reminders for pending sections? Or is in-app only enough for v1?
26. Any need for a **dashboard** per role showing what is pending/overdue?

## I. Miscellaneous

27. The `README.md` referenced a non-existent `DISCUSSION.md`; **already updated** it to point to `REQUIREMENTS.md` / `SUMMARY.md` / `QUESTIONS.md`. Flag if you'd prefer different names.
28. Any **branding** constraints beyond the booklet? (Captured the navy/pale-blue palette + ICF logo in [REQUIREMENTS.md Appendix E](REQUIREMENTS.md) — confirm or provide official brand colors/logo assets.)
29. Is there an **existing data set** (current apprentices/tutors) to import for the first cohort, or do we start empty?

## J. Embedded help content (⭐ — from your latest note)

You asked to *"add info from the docs inside the pages, as help for users."* [REQUIREMENTS.md Appendix C](REQUIREMENTS.md) maps which booklet content goes where. To finalize:

30. ⭐ **Format of the help:** inline **tooltips/info-icons**, a **collapsible box** at the top of each form, a persistent **side panel**, and/or a **dedicated "Guide" page**? (Could be a mix.)
31. Should the **static reference pages** (objectives, "mode d'emploi", synoptic view, exam procedure) be reproduced **verbatim** as a browsable *Guide/Reference* section, in addition to contextual snippets?
32. Is the help identical for all roles, or **role-specific** (e.g., the apprentice sees "how to write the problematique", the tutor sees "how to evaluate")?
33. Any **extra help text** you want that isn't in the booklet (FAQs, "who fills what", contact/support)?

## K. Source-document corrections to confirm (⭐)

Found when verifying against the PDF (details in [REQUIREMENTS.md Appendix D](REQUIREMENTS.md)). Please confirm we should use the **corrected** values in the app:

34. ⭐ **Title:** standardize on **"Manager d'Établissement Marchand (MEM)"** and use **"REM"** only as the référentiel name? (The last page says "Responsable… (REM)".)
35. **CCP 2 evaluation heading** currently shows the wrong activity title — use the correct *"Développer la dynamique commerciale de son périmètre…"*?
36. **Transversal activities** — the section is trainer-owned but the signature line says "tuteur"; use **trainer** for both the comment and the signature?
37. Generally: should the app **silently correct** these source typos, or reproduce the booklet **as-is** (e.g., for consistency with an official document the jury expects)?
