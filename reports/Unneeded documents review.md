# Review of documents that are no longer needed

Date: 16 December 2026
Scope: every documentation-type file in the repository (Markdown, HTML reports, text, archives), excluding `vendor/`, `node_modules/` and the Vite build output. **Status (16 December):** R2–R5 are deleted. The completed plans and specs (A1–A6), the Greenhouse documents (R6) and the onboarding plan are moved to `docs/archive/`. U2 is fixed. Everything else below is still open for your decision.

## Method

- Listed every `.md`, `.html`, `.txt`, `.pdf`, `.zip` and similar file, and checked whether git tracks or ignores it.
- For each project doc, extracted the file paths it mentions and checked whether those files still exist.
- Confirmed the subject of each suspect doc against the code: does Greenhouse exist? Google Calendar? Is the onboarding v2 spike still there?
- Compared the three agent-skill folders file by file.

Recommendations: **Remove** (no longer serves a purpose) · **Archive** (historical record; move out of the main docs) · **Update** (still useful but partly wrong) · **Keep**.

## Summary

| Recommendation | Items | Size |
|---|---|---|
| Remove | 6 items | ≈ 104.8 MB, almost all of it `NearbyWorks.zip` |
| Archive | 13 docs (completed plans, one-off research and audit records) | ≈ 590 KB |
| Update | 6 docs with wrong or stale references | – |
| Keep | Remaining docs (feature, realtime, integration, security procedures, attribution, reports) | – |

---

## 1. Remove

| # | Item | Git | Why it is not needed | Evidence |
|---|---|---|---|---|
| R1 | `NearbyWorks.zip` (104 MB, repository root) | **untracked, not ignored** | A full archive of the project sitting inside the project. One `git add .` would commit 104 MB to history. | Not referenced anywhere. Move it outside the repository if you need the backup. |
| R2 ✅ deleted | `.codeartsdoer/onboarding-spike-todo.md` | tracked | Checklist for the "Onboarding v2" spike. The spike's files are already deleted in the working tree (`organisations/onboarding/v2.blade.php`, `nw-onboarding-v2.css`, `organization-onboarding.js`). | Mentions `resources/css/nw-onboarding-v2.css` and the `organisations.onboarding.v2.*` routes; neither exists. |
| R3 ✅ deleted | `.ai/skills/.code-reviewer-preFnH2F/` | tracked | A temporary folder left by an interrupted skill install (random suffix, 18 November). Nothing lists a `code-reviewer` skill: `boost.json` does not, and no agent folder has one. | `.ai/skills/.code-reviewer-preFnH2F/SKILL.md` only |
| R4 ✅ deleted | `.impeccable/critique/2026-11-23T18-43-48Z__s-organisations-candidates-show-blade-php-a086c9c1.md` | ignored (`.impeccable/critique/.gitignore`) | The output of a single design critique of the candidate page, run once on 23 November. It is not a reference document. | The only file in `.impeccable/` |
| R5 ✅ deleted | `playwright-report/index.html` (540 KB) | ignored | A generated Playwright HTML report from 11 December. It is already ignored by git, so this is local clean-up only. | `.gitignore` contains `/playwright-report/` |
| R6 ✅ archived | `docs/superpowers/specs/2026-10-24-greenhouse-integration-design.md` and `docs/superpowers/plans/2026-10-24-greenhouse-ingest-foundation.md` | tracked | Design and plan for a Greenhouse integration that was never built. The project went with Workable. | No file in `app/`, `config/`, `routes/` or `tests/` mentions Greenhouse; 20 of the 25 paths the plan names do not exist. Move them to an archive instead if you might revisit Greenhouse. |

## 2. Archive (historical record, not current documentation)

These record decisions and completed work. They are not wrong to keep, but next to the living docs they read as instructions. Suggestion: move them to `docs/archive/`, or delete them, since git history keeps them.

| # | Item | Why |
|---|---|---|
| A1 ✅ archived | `docs/superpowers/plans/2026-10-24-workable-ingest-foundation.md` | Plan for work that is done. `app/Integrations/Workable` exists. It still mentions Greenhouse files and `AddCompanyCommand`, which do not exist. |
| A2 ✅ archived | `docs/superpowers/plans/2026-10-28-design-system-consistency.md` | Completed plan. It mentions `dashboard.blade.php`, `manifest.js` and a `PublicPagesRenderTest` that no longer exist. |
| A3 ✅ archived | `docs/superpowers/plans/2026-10-28-native-job-management.md` | Completed plan; native jobs are live. |
| A4 ✅ archived | `docs/superpowers/plans/2026-10-28-hiring-team-wireup.md` | Completed plan; `JobTeamController` is live. |
| A5 ✅ archived | `docs/superpowers/plans/2026-12-11-pricing-page-redesign.md` | Completed plan; the pricing page is shipped and committed. |
| A6 ✅ archived | `docs/superpowers/specs/2026-10-24-workable-integration-design.md`, `…-design-system-consistency-design.md`, `…-native-job-management-design.md`, `…-hiring-team-wireup-design.md` | Design specs for the shipped features above. The feature docs in `docs/` now describe the real behaviour. |
| A7 | `docs/research_notes/Recruitment platform competitive review/marthire_codebase.md` (78 KB) | A snapshot of this codebase taken on 14 December, already out of date. It names `slug.php`, `ReportController`, `Polar/SubscriptionController`, `OrganizationSeat` and others that do not exist. If anyone reads it as current, it will mislead them. |
| A8 | `docs/research_notes/Recruitment platform competitive review/*.md` (the other 5 files, about 300 KB) | Competitor research (Greenhouse, Workable, NextHire, the African market, candidate experience). Useful context, not documentation. |
| A9 | `research_notes/Polar plan change strategy/*.md` (3 files, **untracked**, at the root) | Research behind `reports/Polar plan change strategy.md`. It sits in a second `research_notes/` folder at the root; move it next to the other research notes. |
| A10 | `docs/reviews/applicant-ats-benchmark.md` | Research note from 22 November (Workable and Greenhouse form fields). |
| A11 | `docs/security-audit-2026-11.md` | The audit from 18 November. All its findings are marked fixed; the December reviews in `reports/` supersede it. Keep it as an audit record, in an archive or in `reports/`. |

## 3. Update (still needed, but partly wrong)

| # | Item | What is wrong | Fix |
|---|---|---|---|
| U1 | `docs/integrations/organization-google-calendar-meet-implementation.md` | A plan for a Google Calendar and Meet integration that was **never started**: 13 of the 28 files it describes do not exist, and the doc itself says "The application code has not been changed". It sits beside the real integration docs (`polar-billing.md`), so it reads as documentation of a live feature. | Move it to `docs/superpowers/specs/` or a `docs/proposals/` folder, or delete it if the feature is off the roadmap. |
| U2 ✅ fixed | `docs/onboarding/marthire-onboarding-implementation.md` and `marthire-onboarding-implementation-plan.md` | Both refer to `resources/js/organization-onboarding.js`, which is deleted in the working tree; the code is now `resources/js/onboarding.js`. The plan file is also a completed plan (archive candidate). | Update the path in the implementation doc and archive the plan. |
| U3 | `docs/live-table-inventory.md` | Mentions `resources/views/dashboard.blade.php`, which does not exist. | Point it at the role dashboards that do exist. |
| U4 | `public/asset/marthire/SOURCES.md` (line 43) | Credits `public/job-interview-720p.mp4`, which is deleted in the working tree and no longer used. | Remove that row. Keep the file: it holds the licence attributions for the remaining images and icons. |
| U5 | `README.md` | Opens with an empty "About Marthire" heading. The rest covers only Workable. Setup, billing and deployment are missing. | Fill in a short overview and link to `docs/`. |
| U6 | `docs/security/APP_KEY_ROTATION.md` | Includes code for `app/Services/KeyVersioningService.php`, which does not exist. It reads as if the service were part of the app. | Label that code as an example, or remove it. The rest of the procedure is valid: `config/app.php` has `previous_keys`. |

## 4. Duplicated agent-skill folders (decision)

| Folder | Content | Used by |
|---|---|---|
| `.agents/skills/` (234 files) | Matt Pocock skills plus Laravel Boost skills | Boost (`boost.json`, agent `codex`) |
| `.codeartsdoer/skills/` (39 folders) | **Byte-identical** copies of 39 folders in `.agents/skills/` | `AGENTS.md` ("check `.codeartsdoer/skills`") |
| `.ai/skills/` (45 files) | `laravel-best-practices`, `laravel-security` and `security-review`; they differ from the `.agents` copies only by blank lines | Laravel Boost's custom-skill source folder: `laravel-security` and `security-review` are not built into Boost and probably come from here. **Keep.** |

Recommendation: keep `.ai/skills/` (except R3). Keep only one copy of the 39 shared skills. If `.codeartsdoer/skills/` is the one to drop, change `AGENTS.md` to point at `.agents/skills/` first. These are your tooling choices, so nothing was changed.

## 5. Keep

- **Feature and behaviour docs:** `docs/application-wizard.md`, `candidate-review-workspace.md`, `international-phone.md`, `job-publication.md`, `location-selection.md`, `marthire-branding.md`, `organization-demo-request-workflow.md`, `shared-alerts.md`, `docs/onboarding/assets.md`.
- **Realtime:** all 6 files in `docs/realtime/`. Every path they mention exists.
- **Integrations and operations:**
  - `docs/integrations/polar-billing.md`.
  - `docs/production-redis-incident-runbook.md`. This one is still relevant: rate-limit counters default to Redis (`RATE_LIMIT_STORE=redis`). This also corrects item 2.13 of the architecture review: keep `predis`.
  - `docs/production-waf-setup.md`.
- **Reports:** all 4 in `reports/` (including this one). They are **untracked**; commit them or add them to `.gitignore`.
- **Developer and tooling:**
  - `resources/FRONTEND.md`, `AGENTS.md` and `tests/Fixtures/workable/README.md`.
  - The licence and attribution files: `public/asset/marthire/flags/LICENSE.md`, `flags/SOURCES.md`, `how-it-works/SOURCES.md`, and `SOURCES.md` once U4 is fixed. Image licences require them.
  - `public/robots.txt`.

## Suggested clean-up, in order

1. Move `NearbyWorks.zip` out of the repository (R1). Add `*.zip` to `.gitignore`.
2. Delete R2–R5, which are not useful under any decision.
3. Decide on the Greenhouse and Google Calendar plans (R6, U1): archive or delete.
4. Create `docs/archive/` and move A1–A11 into it, or delete them and rely on git history.
5. Make the six small updates in U1–U6.
6. Pick one agent-skill folder (section 4).

Once you say which items to act on, the removals and moves are about 10 minutes of work, and none of them affects application code or tests.

## Done on 16 December

- **Deleted:** `.codeartsdoer/onboarding-spike-todo.md`, `.ai/skills/.code-reviewer-preFnH2F/`, the one-off critique in `.impeccable/critique/`, and `playwright-report/index.html`. `.impeccable/` itself stays: it holds the design skill's config files.
- **Moved** with `git mv`, then unstaged to match the rest of the working tree; git will still show them as renames when committed:
  - the 6 plans and 5 specs from `docs/superpowers/` to `docs/archive/plans/` and `docs/archive/specs/` (`docs/superpowers/` no longer exists);
  - `docs/onboarding/marthire-onboarding-implementation-plan.md` to `docs/archive/plans/`.
- **Added:** `docs/archive/README.md`, which explains what the archive holds and marks Greenhouse as never built.
- **Fixed:** `docs/onboarding/marthire-onboarding-implementation.md` now links to the plan's new location, and names `resources/js/onboarding.js` (the organization wizard) instead of the deleted `organization-onboarding.js`.
- **Not done:**
  - R1 (`NearbyWorks.zip`, your backup to move);
  - A7–A11 (research notes and the November audit; not plans);
  - U1 and U3–U6;
  - the skill-folder decision (section 4).
