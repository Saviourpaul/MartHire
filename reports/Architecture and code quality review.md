# Architecture and code quality review: Marthire (NearbyWorks)

Date: 16 December 2026
Scope: the whole Laravel 12 application on the `staging` branch, including the uncommitted Polar billing, billing notification and security work, which was reviewed and left in place.

## Summary

The application is in better shape than its size suggests. Its core seams are sound and consistently applied:

- **Tenant isolation**: `OrganizationContext`, `OrganizationScope` and `BelongsToOrganization`, with an explicit `withoutGlobalScope` at every public entry point.
- **Authorization**: policies plus `OrganizationPermissions`.
- **Notifications**: an outbox with `afterCommit` dispatch, so email never runs inside a transaction.
- **Billing sync**: idempotent and safe against out-of-order Polar deliveries.

The suite has 579 tests. Instrumenting the full run found **no N+1 lazy-loading** in any multi-row query.

The debt sits in three places:

1. **Dead code from earlier redesigns.** Several controllers and methods rendered views or redirected to routes that no longer exist, and nothing routed to them. Some unused Blade components and CSS were left over too.
2. **Operational and performance risks.** The city lookup ran against an unindexed 150,000-row table. The Workable webhook was blocked by CSRF. Thirty-four security advisories were open in installed Composer packages (now patched; see 4.1.1).
3. **A large, hand-written stylesheet.** `app.css` has 12,300 lines, 83 distinct hex colours and about 15 different breakpoints. That is the main source of design inconsistency.

The safe, high-impact items are done (see [Changes applied](#changes-applied)). Items that change a feature, a dependency set or the UI need a decision from you; they are listed in [Decisions needed](#decisions-needed) and the [Plan](#plan).

Severity: **Critical**, **High**, **Medium**, **Low**. Priority: **P0** (do now), **P1** (next sprint), **P2** (when touching the area), **P3** (backlog).

---

## 1. Architecture map

| Layer | What is there | Assessment |
|---|---|---|
| Routes | One `routes/web.php` (439 lines) plus Breeze `auth.php` | Readable, with comments on the non-obvious binding order. Route-model bindings are deliberately unscoped and re-authorized: good. |
| Controllers | 50+ controllers. Largest: `Admin/UserManagementController` (639 lines), `JobController` (now 389) | Mostly thin, delegating to services and form requests. `UserManagementController` mixes CRUD, CSV export and private-file streaming. |
| Services | 46 services in one flat `app/Services` folder, plus `Billing/` | Domain logic lives here, with transactions and row locks used correctly. The flat folder hides which services belong to which domain (applicant, organization, admin, notifications). |
| Support | Tenancy (`OrganizationContext`, `OrganizationPermissions`), sanitizers, builders, location data | Good locality. `OrganizationPermissions` is the single source for organization roles. |
| Models | 40 models. Tenant models use `BelongsToOrganization`, which also blocks cross-tenant writes. | Strong invariant enforcement in model events. |
| Jobs and queue | Polar webhook job, mail jobs, Workable jobs, notification outbox | Production runs `QUEUE_CONNECTION=sync`, so retries and backoff on jobs do nothing (see 4.4). |
| Integrations | `app/Integrations/Workable` (client, DTOs), `app/Actions/Workable`, `app/Services/Billing` (Polar over the HTTP client) | Workable is well layered. Billing is compact and idempotent. |
| Frontend | Blade with Alpine; 25 JS modules imported by `app.js`; Tailwind 3 through PostCSS; custom `nw-*` CSS | Every JS module is used. The CSS is the weak point (section 3). |

### Multi-tenancy

- `InitializeOrganizationContext` runs on every web request. It loads the user's active memberships, picks the session's active organization and sets the scope. Non-organization users get unscoped access, which is correct because their queries are filtered by ownership in policies.
- `BelongsToOrganization` refuses to create or update a record for another organization, and never lets `organization_id` change. This is the strongest guarantee in the codebase.
- Public pages (`PublicJobService`, careers pages) explicitly use `withoutGlobalScope(OrganizationScope::class)`. The scope therefore never silently hides public jobs from an organization user browsing the board.
- **Gap:** a user can belong to several organizations, and the middleware honours `session('active_organization_id')`, but no route lets them switch. `OrganizationContextController` exists for this and is not routed. See [Decisions needed](#decisions-needed).

### Authorization

- Route middleware (`role:*`, `active.account`, `verified`) gives the coarse gate; policies (`JobPolicy`, `ApplicationFormPolicy`, `OrganizationPolicy`, `UserPolicy` and others) give the fine one.
- Some inline `abort_unless($user->isAdmin())` and `isApplicant()` checks remained in controllers, which goes against the project's rule. The two admin ones are converted (section 5). The applicant ones in `ApplicantProfileController` repeat the route's `role:applicant` middleware and are listed as P2.
- Role checks in views (`layouts/navigation`, `profile/edit`) choose *which* menu or title to show, not *whether* access is allowed. They are acceptable as presentation logic.

### Billing (Polar)

- `PolarSubscriptionSync` locks the organization row, ignores deliveries older than `polar_synced_at`, refuses to let an old subscription's end downgrade a newer one, and keeps a failed notification from undoing a plan change. This is correct and robust.
- Webhooks are stored in `webhook_calls` (Spatie) and pruned after 30 days by the scheduler.
- See 4.4 for what `sync` queues mean for retries.

---

## 2. Findings: code organisation and cleanup

| # | Finding | Severity | Priority | Status |
|---|---|---|---|---|
| 2.1 | `JobController::listings`, `browse` and `show` were an old public job board. They rendered the views `client.jobs-listings`, `Browse-jobs`, `job-details` and `client.job-details`, none of which exist, and no route pointed at them. About 140 lines, plus a private `rules()` that nothing called. | Medium | P0 | **Removed** |
| 2.2 | `WorkableJobController::home`, `dashboard` and `index` were unrouted; `PublicJobController` replaced them. | Low | P0 | **Removed** |
| 2.3 | `Admin\ReportController` rendered `admin.Reports`, which does not exist; unrouted. | Medium | P0 | **Removed** with `AdminReportRequest`. `AdminReportService` (645 lines, tested) is kept; see [Decisions needed](#decisions-needed). |
| 2.4 | `OrganizationNotificationController` rendered `organisations.notifications`, which does not exist; unrouted. `NotificationController` replaced it. | Low | P0 | **Removed** |
| 2.5 | `Admin\PlatformSettingsController::edit`, `update`, `mail`, `permissions`, `templates` and `updateTemplate` rendered missing `settings.*` views and redirected to missing `admin.settings.*` routes. Only `updateSocialLinks` is routed. | Medium | P0 | **Removed** with `UpdatePlatformSettingsRequest` and `UpdateSystemEmailTemplateRequest`. The service methods behind them are kept; see [Decisions needed](#decisions-needed). |
| 2.6 | `NotificationPreferenceController` duplicated `SettingsController::updateNotificationPreferences` (same service, same two updates) and was unrouted. | Low | P0 | **Removed** with `UpdateMembershipNotificationPreferencesRequest` |
| 2.7 | `ExpirationResponse` sent the "application closed" page's button to `route('client.jobs-listings')`, which does not exist. Rendering that page would throw a 500 error instead of showing the friendly expiry page. | Medium | P0 | **Fixed**: now `jobs.index` |
| 2.8 | `InitializeOrganizationContext` listed three dead route names (`Browse-jobs`, `client.jobs-listings`, `job-details`) as unscoped routes. They were harmless but misleading. | Low | P0 | **Fixed** |
| 2.9 | Unused Blade views: `components/donut`, `sparkline`, `dropdown`, `dropdown-link`, `nav-link`, `responsive-nav-link`, `auth-session-status` (Breeze leftovers), `organisations/jobs/show-redesigned`, `client/job-application/partials/profile`. Each was checked against `@include`, `<x-…>`, `view()`, `Route::view`, JS and tests. | Low | P0 | **Removed**, with their dead `.nw-donut` and `.nw-spark` CSS (about 1.5 KB) |
| 2.10 | Ten unused `use` imports in nine files (controllers, middleware, services, a seeder, tests). | Low | P0 | **Removed** with Pint's `no_unused_imports` rule only, so no unrelated style changes |
| 2.11 | Composer `polar-sh/sdk` (and 5 transitive packages) was required with a `*` constraint, but billing calls Polar through `Http::`. Its auto-discovered provider registered an unused singleton. | Low | P0 | **Removed** |
| 2.12 | npm `@tailwindcss/vite` (Tailwind **4**) was installed beside the Tailwind **3** PostCSS setup the build actually uses. Neither `vite.config.js` nor `postcss.config.js` referenced it. | Low | P0 | **Removed**; `npm run build` passes |
| 2.13 | `predis/predis` is required while `.env.example` sets `REDIS_CLIENT=phpredis`. Rate-limit counters default to Redis (`RATE_LIMIT_STORE=redis`, see `docs/production-redis-incident-runbook.md`), and shared hosts rarely have the `phpredis` extension, so production probably uses predis. **Keep it.** Its advisory is fixed by the 3.8.1 update (4.1.1). | Low | – | Keep. Set `REDIS_CLIENT` in `.env.example` to whatever production uses. |
| 2.14 | `slugs` table: its model (`app/Models/slug.php`) is already deleted in the working tree, and the table has 0 rows and no references. | Low | P2 | Open: add a migration that drops it once production is confirmed empty |
| 2.15 | `NearbyWorks.zip` (104 MB) sits untracked in the repository root and is not in `.gitignore`. One `git add .` would commit it. | Medium | P1 | Open: move it out or add it to `.gitignore` (your file, so not touched) |
| 2.16 | `research_notes/` and `docs/research_notes/` both exist. | Low | P3 | Open: merge into `docs/` |
| 2.17 | Naming. Root views and URLs are PascalCase (`/About`, `/ContactUs`, `Home.blade.php`, `JobDetail.blade.php`), while the rest is kebab-case. The domain has three "job" models (`Job` on `job_posts`, `JobPosting` for Workable, the queue's `jobs` table) and two "application" models (`ApplicationForm` native, `JobApplication` Workable). | Low | P3 | Open: a `GLOSSARY.md` costs nothing; renames need redirects and are not worth the risk now |
| 2.18 | `routes/web.php` keeps a 60-line inline closure for `/email-test/{template}` (local only) and two closures for `About` and `ContactUs`. | Low | P3 | Open: `Route::view` and a small controller |
| 2.19 | `AppServiceProvider::boot` reads `platform_settings` on every boot, console commands included. It is wrapped in `try`, so it is safe, but it costs one query per process. | Low | P3 | Open: cache the two columns |
| 2.20 | `User` falls back to `asset('admin/assets/images/Avatar.png')` for users without a photo (`app/Models/User.php:173` and `:177`). That file has never been in the repository, so the admin applicants list shows broken images and logs 404s. The browser check found this. | Low | P1 | Open: add the image, or render initials as the `avatar-upload` component does |

## 3. Findings: design consistency

| # | Finding | Severity | Priority |
|---|---|---|---|
| 3.1 | `resources/css/app.css` is 12,300 lines of hand-written `nw-*` CSS. It contains 83 distinct hex colours against 50 `--nw-*` tokens, so many colours bypass the tokens. Dark mode overrides are scattered per component. | Medium | P2 |
| 3.2 | About 15 breakpoints are in use: 380, 440, 479, 639, **640**, 767, 900, 991, 1023, **1024**, 1199, 1279 px and more. Pairs such as 639/640 and 1023/1024 mean the same thing written two ways. Settle on Tailwind's `sm 640 / md 768 / lg 1024 / xl 1280`. | Low | P2 |
| 3.3 | Buttons and inputs use both the Breeze components (`<x-primary-button>` in 13 views, `<x-text-input>` in 13) and hand-written `nw-*` markup. New screens should use one family. | Low | P2 |
| 3.4 | 24 inline `style=""` attributes in views, mostly dynamic widths and colours; the dynamic ones are legitimate. | Low | P3 |

Practical fix: do not rewrite the stylesheet. Each time a screen is touched:
- replace its raw hex values with `--nw-*` tokens;
- move its breakpoints to the four standard ones;
- move its buttons and inputs to one component family.

A lint guard helps: a Stylelint `color-no-hex` rule scoped to new CSS. Splitting `app.css` into per-area files under `resources/css/` (the pattern `nw-pricing.css` and `nw-onboarding.css` already follow) makes ownership visible.

## 4. Future risks

### 4.1 Security

| # | Finding | Severity | Priority | Fix |
|---|---|---|---|---|
| 4.1.1 | `composer audit` reported **34 advisories in 10 packages**: one **critical** (`symfony/psr-http-message-bridge`, bypass of `UriSigner`, which signed URLs depend on) and several **high** (`symfony/http-foundation`, `symfony/mime`, `symfony/html-sanitizer`). Signed URLs and HTML sanitizing are both used here. | **High** | **P0** | **Fixed**: 14 Symfony packages 7.4.26 → 7.4.27, `laravel/pint` 1.30.4 → 1.30.7 and `predis/predis` 3.8.0 → 3.8.1, all patch releases inside existing constraints with no other lockfile changes. `composer audit` now reports no advisories. The full suite and the browser checks pass on the new versions. |
| 4.1.2 | The admin route group lacked `active.account`. Only some admin routes had it. Suspension already revokes sessions (`authentication_version`), so this was defense in depth. | Low | P0 | **Fixed**: added to the group; redundant per-route copies removed |
| 4.1.3 | Inline admin checks in `AccountDeletionController` and `UserManagementController`. | Low | P0 | **Fixed**: `UserPolicy::viewAccountDeletions` and `UserPolicy::viewApplicantFiles` (the latter returns 404 for non-applicants, as before) |
| 4.1.4 | `WorkableWebhookController` logs `provided_signature` on failure and has no timestamp or replay check. Its handlers are all `TODO` stubs today. | Low | P2 | Drop the signature from the log. When the handlers are written, add a delivery-ID check (as Spatie does for Polar). |
| 4.1.5 | The previous security review (`reports/Security review payments users applications.md`) has its items fixed in the working tree. They were not changed. | – | – | – |

### 4.2 Performance

| # | Finding | Severity | Priority | Fix |
|---|---|---|---|---|
| 4.2.1 | `cities` (150,734 rows) and `states` (5,017 rows) from `nnjeim/world` had **no index** on `state_id` or `country_id`. Every uncached city list, and every location validation on profile and application submit (`WorldLocations::stateExists` / `cityExists`), scanned the whole table. Measured locally: **122 ms → 1.5 ms per lookup** (about 78×). | **High** | P0 | **Fixed**: migration `2026_12_16_120000_add_lookup_indexes_to_world_tables`. It is idempotent, skips missing tables, and rollback was tested. **It must be run in production** (see [Deployment note](#deployment-note)). |
| 4.2.2 | Lazy loading (N+1). The suite was run with a violation logger: **zero violations** across 579 tests. | – | – | **Guard added**: `Model::preventLazyLoading()` is on whenever tests run, so new N+1 queries fail the suite. It is off in local and production. |
| 4.2.3 | The layout view composer re-queried the user's organization memberships, which `InitializeOrganizationContext` had already loaded. One extra query on every organization page. | Low | P0 | **Fixed**: reuses the request attribute and falls back to the query. |
| 4.2.4 | Unbounded lists. Admin and organization tables paginate (`LiveTables`); `PublicJobService::open()` caps at 90. No `::all()` in `app/`. | – | – | OK |
| 4.2.6 | The main `app.js` bundle is **514 kB minified (160 kB gzip)** and loads on every page, public pages included. `job-form.js` imports Quill (and its CSS) statically, and Echo with `pusher-js` is always bundled. Only the PDF viewer, phone input and résumé autofill are split out with `import()`. | Medium | P2 | Load Quill with `import()` only when a job form is on the page, as `international-phone` already is, and start Echo only in signed-in layouts. Measure the saving with `vite build` before and after. |
| 4.2.5 | Index gaps on tables that grow with usage: `application_forms.status`, `interviews.status`, `team_invitations.email`, `candidate_messages.status`. They are small today, but `status` is filtered on dashboards. | Low | P2 | Add composite `(organization_id, status)` indexes when the dashboards slow down. Check with `EXPLAIN` on production data first. |

### 4.3 Data and tenant isolation

| # | Finding | Severity | Priority |
|---|---|---|---|
| 4.3.1 | Route bindings for tenant models are unscoped by design, because they run before the tenant middleware. Every such binding is re-authorized by a policy. The pattern is documented inline and correct, but a new route on a tenant model that forgets `Gate::authorize` would leak across tenants. | Medium | P1: add a feature test that walks `Route::getRoutes()` and asserts every route binding a tenant model has an `authorize` call or a `can:` middleware, or keep a checklist in `AGENTS.md`. |
| 4.3.2 | `OrganizationContext` is `scoped` (per request or job), which is correct for Octane and queues. Queued jobs that touch tenant data must call `runInOrganization`. Today's jobs do so or use explicit unscoped queries. | Low | P3 |

### 4.4 Queues, scheduler and webhooks on shared hosting

| # | Finding | Severity | Priority | Fix |
|---|---|---|---|---|
| 4.4.1 | With `QUEUE_CONNECTION=sync`, the `$tries` and `$backoff` on `ProcessPolarWebhook` and the mail jobs never apply. A failure inside the Polar job returns HTTP 500 to Polar, which then retries the delivery on its own schedule. That is acceptable because the sync is idempotent, but each retry adds a `webhook_calls` row. | Low | P2 | Document it in `docs/integrations/polar-billing.md`. Leave the job class as it is, so moving to a database queue later needs no code change. |
| 4.4.2 | Everything scheduled (`workable:sync`, `notifications:drain-outbox` **every minute**, `accounts:process-inactivity`, `jobs:close-expired`, `model:prune` for webhooks) depends on a cron entry running `php artisan schedule:run` every minute. Without it, outbox emails, job expiry and deletion processing stop silently. | **High** (if missing) | **P0** | Confirm in cPanel → Cron Jobs: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1`. |
| 4.4.3 | `POST /webhooks/workable` was not exempt from CSRF, so every real delivery got **419** before its signature check ran. Tests could not catch this, because Laravel skips CSRF verification in tests. There is no functional loss today, since the handlers are stubs and the 30-minute sync does the work. | Medium | P0 | **Fixed**: added to `validateCsrfTokens(except:)` |

### 4.5 Error handling and regression risk

- `bootstrap/app.php` renders friendly 401, 403, 410 and 419 pages through `ExpirationResponse`. 2.7 was the one broken path in it.
- Billing notifications are wrapped in `try`/`log` so they cannot roll back a plan change: good.
- The largest regression risk is in the large controllers (`UserManagementController`, `JobController::update`), which hold transactional file handling inline. P2: move file-swap logic (`JobController` logo replace and remove) into a small service shared with `OrganizationSettingsService`.

---

## Changes applied

All changes are uncommitted, beside your existing work.

**Removed (each verified unused by searching routes, views, `@include`/`<x-…>`, config, JS and tests):**
- `app/Http/Controllers/Admin/ReportController.php`
- `app/Http/Controllers/OrganizationNotificationController.php`
- `app/Http/Controllers/NotificationPreferenceController.php`
- `app/Http/Requests/AdminReportRequest.php`
- `app/Http/Requests/UpdatePlatformSettingsRequest.php`
- `app/Http/Requests/UpdateSystemEmailTemplateRequest.php`
- `app/Http/Requests/UpdateMembershipNotificationPreferencesRequest.php`
- Views:
  - `components/{donut,sparkline,dropdown,dropdown-link,nav-link,responsive-nav-link,auth-session-status}`
  - `organisations/jobs/show-redesigned`
  - `client/job-application/partials/profile`
- Dead methods in `JobController`, `WorkableJobController` and `Admin\PlatformSettingsController`.
- Dead `.nw-donut` and `.nw-spark` CSS.
- Composer package `polar-sh/sdk` and its 5 transitive packages, and npm package `@tailwindcss/vite`. Assets rebuilt with `npm run build`.
- 10 unused imports.

**Fixed or improved:**
- `ExpirationResponse`: the "application closed" button pointed to a missing route.
- `InitializeOrganizationContext`: removed dead route names.
- `bootstrap/app.php`: Workable webhook exempt from CSRF.
- `routes/web.php`: `active.account` on the whole admin group.
- `UserPolicy`: `viewAccountDeletions` and `viewApplicantFiles`, used by the two admin controllers in place of inline role checks.
- `AppServiceProvider`: lazy-loading guard in tests; layout composer reuses the request's memberships.
- New migration `2026_12_16_120000_add_lookup_indexes_to_world_tables`, applied locally.

## Deployment note

Deploy the updated `vendor/` together with this change: run `composer install --no-dev` from the new `composer.lock`, or upload the rebuilt `vendor/` folder if the host has no Composer. Without it, production keeps the vulnerable Symfony 7.4.26.

Run `php artisan migrate --force` on production to create the two location indexes. On a 150k-row table this takes about one second. If production has no SSH, use the same route you use for the other pending billing migrations from this branch.

## Decisions needed

These are working features or code that nothing currently reaches. Wire them up or delete them; I did not guess.

1. **Organization switcher.** `OrganizationContextController` and `SwitchOrganizationRequest` work, but no route or UI calls them, so a user with two organizations is stuck on the first. Wire a `POST /organisations/switch` and add a menu entry, or delete the controller.
2. **Sign out other devices.** `SecuritySessionController` and `AccountLifecycleService::revokeOthers`, with an emailed security challenge, have no route or button. Add the route and a button on the settings page, or delete them.
3. **Admin reports.** `AdminReportService` (645 lines, with a test) has no controller or view since 2.3. Build the reports page, or delete the service and its test.
4. **Admin platform branding and system email templates.** `PlatformSettingsService::update`, `updateSystemEmailTemplate` and `discardPendingUploads` (about 120 lines) are unreachable since the settings page was consolidated to social links. Wire them into `settings.blade.php`, or delete them.

## Plan

| Phase | Items | Effort |
|---|---|---|
| **P0 – now** | 4.4.2 confirm the scheduler cron · run the new migration in production · (done) 2.1–2.11, 4.1.1, 4.1.2, 4.1.3, 4.2.1, 4.2.3, 4.4.3, 2.12 | Half a day |
| **P1 – next sprint** | Decisions 1–4 · 2.15 the stray zip · 2.20 missing default avatar · 4.3.1 route-authorization test | 1–2 days |
| **P2 – when touching the area** | 3.1–3.3 CSS tokens, breakpoints and one component family · 4.2.5 status indexes · 4.2.6 bundle splitting · 4.4.1 docs · 4.1.4 webhook log · applicant-profile inline checks to a policy · 2.14 · split `UserManagementController` (exports and file streaming into their own controllers) · group `app/Services` by domain (`Applicants/`, `Organizations/`, `Admin/`, `Notifications/`, `Billing/`) | Ongoing |
| **P3 – backlog** | 2.16–2.19 · `GLOSSARY.md` for the job and application models | Small |

## Verification

- **Tests:** the related groups (admin, jobs, Workable, locations, settings, notifications; 293 tests) passed after the changes. The full suite (`php artisan test --parallel --processes=8 --compact`) passed: **579 tests, 3,671 assertions**, with the new lazy-loading guard on.
- **Chrome (Playwright, `channel: 'chrome'`) against the local server:** 18 of 19 checks pass.
  - Public: home, job board and job detail.
  - Admin: dashboard, account deletions (new `UserPolicy::viewAccountDeletions`), applicants list, jobs, settings, and résumé preview for a non-applicant (404, as before, through `UserPolicy::viewApplicantFiles`).
  - Location lookups: states and cities.
  - Organization: dashboard, jobs, candidates, settings and billing.
  - Webhook: `POST /webhooks/workable` now reaches its controller (locally it answers "Webhook not configured", because no secret is set) instead of a CSRF 419.
  - The one failing check is the pre-existing missing avatar image (2.20).
  - Not exercised in the browser: the organization job detail page, because the seeded organization has no jobs. Its feature tests pass.
- **Measured:** an uncached city lookup is 122 ms before the index and 1.5 ms after it.
