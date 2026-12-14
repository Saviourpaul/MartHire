# Marthire foundation audit (pre-subscription)

Date: 2026-12-14
Scope: architecture, security, code quality and UI, ahead of building plan limits and billing.
Method: four parallel read-only audits (tenancy and authorization; input, upload and session
security; architecture and performance; UI consistency). Every finding below was checked against
the code before it was acted on. Each fix comes with tests and a browser check.

## Verdict

The foundation is stronger than most codebases at this stage. Tenant isolation fails closed, the
candidate pipeline is a real state machine, file serving is careful, and the notification outbox is
transactional. Those parts should not be rewritten.

The weaknesses sit in three places:

1. **Account status.** "Pending" means two different things.
2. **Job lifecycle.** The rules for job status are scattered across several files.
3. **Duplicated permission rules.** Role lists are restated outside the one permission matrix.

All three need fixing before plan limits can be enforced reliably.

## Fixed in this pass

| # | Severity | Issue | Fix |
|---|---|---|---|
| S1 | **High** | Any org user could make a job point at another tenant's (or the platform's) image on the shared public disk, then delete that file by deleting the job or removing its logo. The `logo` field accepted any string path when no file was uploaded. | `logo` must be an uploaded image; a string is rejected (`prohibited`). The controller never takes a logo path from the request. `StoreJobRequest`, `UpdateJobRequest`, `JobController`. |
| S2 | Medium | An admin set to **Pending** could still sign in and use admin tools: exports, job suspension, password resets. | `active.account` now covers the admin, organisation and client route groups. Login refuses verified accounts that are not active. |
| S3 | Medium | Google sign-in, or accepting a team invite, silently set a held (Pending) account back to **Active**. | Only the *first* email verification activates an account. After that, status belongs to administrators. `EmailVerificationService::activate`. |
| S4 | Low | Interview confirm/decline read `version` with `input()`, so a POST body could override the signed query value. A forwarded old link could answer a rescheduled interview. | The version is read from the signed query string only. |
| S5 | Low | Password re-check (`confirm-password`) and account deletion had no rate limit. Someone with a stolen session could brute-force the password. | `throttle:6,1` on both. |
| S6 | Low | Org-written interview email subjects and bodies went through Markdown, so links, images (tracking pixels) and headings could be injected into candidate emails. | Subject and body are rendered as escaped HTML that Markdown never parses. |
| S7 | Low | No HSTS header. | `Strict-Transport-Security: max-age=31536000` on HTTPS responses. |
| A1 | Medium | An org could **close an admin-suspended job**, overwriting moderation state. | `close` ignores suspended jobs and explains why. The UI no longer offers Close or Edit on suspended jobs. |
| A2 | High (perf) | `OrganizationPermissions::membership()` ran the same query on every `can()` call, about 60 extra queries on the jobs list page. | Memoized per request (scoped binding), flushed whenever a membership row changes. |
| A3 | Medium | About 230 lines of dead code: unrouted controller methods that render views that don't exist (`JobController::listings/browse/show/rules`, `WorkableJobController::home/dashboard/index`, `JobApplicationController::index/documents/notifications`), the unused `slug` model, `show-redesigned.blade.php`, an orphan 363-line partial, stale route names in the org-context middleware. The dead `rules()` also had the S1 hole. | Deleted. The `slugs` table was **not** dropped, so no data migration is involved. |
| A4 | Low | `ExpirationResponse` linked to a route that doesn't exist (`client.jobs-listings`). That was a latent crash. | Points to `jobs.index`. |
| U1 | High | The org **job detail page** had no actions (Edit, Close, public page) and a hard-coded "Job Details" heading. | Heading is now the job title; actions are in the layout's actions slot; each one respects the policy and job status. |
| U2 | High | Unknown icon names silently fell back to an arrow. The job page showed arrows for Category, Deadline, identity and screening. | Added `calendar-x`, `folder`, `help-circle`, `image`, `shield`. Unknown icons now throw in local and testing. |
| U3 | High | Recent "minit update" commits removed the `data-live-table` wrappers from the org dashboard, candidates list, admin dashboard and client dashboard, but left their closing `</div>`. Those pages stopped live-refreshing, the stray closes ended the layout container early, and on the client dashboard the profile modal fell out of its Alpine scope. | Wrappers restored with their original topics. A script check of every view found no other imbalance. |
| U4 | Medium | `x-text-input` pointed `aria-describedby` at an error id that `x-input-error` never rendered, so screen readers missed field errors. | `x-input-error` takes `for`; 29 fields are wired. |
| U5 | Medium | Nested `<main>` landmarks (client dashboard, profile); "New roles" nav link to a missing anchor; "Find jobs" and job search shown to org and admin users; a success message shown twice on email templates. | Fixed. |
| U6 | Low | Job titles in the jobs table were not links; the main action was hidden in a menu. | Title links to the job. |
| U7 | Medium | The org dashboard was a dead end: recent applications didn't link anywhere, and allowed/not-allowed permissions were shown only by a near-invisible green icon. | Rows link to the candidate; permissions have screen-reader text and a visible ink-coloured check. |
| U8 | Medium | The applicant **Resume** upload section was deleted from the profile while the profile checklist still linked to `#resume`, and resume autofill code still existed. | Section restored from the commit before it was removed. |
| U9 | Low | The brand name changed from "Marthire" to "MartHire" in four layouts. | Restored "Marthire". The CSP script hashes are unchanged. |
| S8 | Low | The demo-request honeypot field accepted any URL, so bots that filled it got through. | The honeypot must be empty (`prohibited`). |
| T1 | **High** | **The test suite could not run.** Duplicate `uses(TestCase::class)` calls stopped Pest from loading, so CI was red. Once it loaded, 27 tests failed: they were stale against current behaviour (onboarding gate, demo-request-only org access, legacy `job_id` redirects), and one had its fixture email and password blanked out. Tests also called the live Have I Been Pwned API. | Fixed: 507 tests and 3,323 assertions pass. HIBP is faked in `TestCase`. New helpers: `onboardedOrganizationUser()` and `completeOrganizationOnboarding()`. |

## Open findings, prioritized

### P1: do before plan limits

1. **Job lifecycle state machine.** Status changes (draft, open, closed, suspended, expired) are
   written inline in five places: `JobController` store, update and close; `CloseExpiredJobs`; the
   admin `JobManagementController`. Editing a **closed** job with "publish" reopens it. That may be
   intended ("republish"), but it is undocumented and untested, and an "active jobs" plan limit
   needs a single place where jobs get published.
   *Plan:* add `JobStatus::canTransitionTo()`, matching the existing `CandidatePipelineStage`. Move
   status changes into one `JobLifecycle` service called inside the existing org-locked
   transaction. **Decision needed:** may a closed job be republished?
2. **Permission rules restated outside `OrganizationPermissions`.** "Owner and HR see every job" and
   "who may email candidates" are repeated as raw role lists in `WorkflowNotificationService` and
   `NotificationInboxService`. "HR cannot assign Owner" appears in 5 files.
   *Plan:* add `rolesWith($permission)` and `assignableRoles($actor)`, and derive the recipient
   queries from them.
3. **Applicant cap concurrency.** `ApplicationFormService::submit` takes a *shared* job lock, so a
   count-based cap would race. A cap needs an exclusive lock or a counter row.
4. **Pending vs on-hold.** Status `pending` means both "email not yet verified" and "held by an
   admin". This pass makes the two behave correctly. A separate status or `held_at` column would
   make the difference explicit.

### P2: next

- **Shared slug helper.** `Job` and `Organization` each have their own slug generator. One probes
  one query per suffix; both 500 on a unique-key race. Replace with a shared helper that retries.
- **One duplicate-key check.** Three different ways of spotting duplicate-key errors; use Laravel's
  `UniqueConstraintViolationException` everywhere.
- **One file streamer.** The admin `UserManagementController` has its own copy of the path-safety
  and MIME-sniffing logic. Move it into `ApplicationDocumentFileService`.
- **Stream CSV exports.** Exports load every row (`->get()`) before streaming. Use `lazy()`.
- **Public listings.** `PublicJobService::open(90)` loads 180 rows, with a filesystem `exists()`
  per logo, just to fill "similar roles". Cap related jobs at 6–12.
- **CSP.** Drop `unsafe-inline` and `unsafe-eval`: move to nonces or the Alpine CSP build. Remove
  `ws://localhost` outside local. This needs page-by-page browser checks, so it is a project of its
  own.
- **Behind a load balancer.** Add `trustProxies()`, or every per-IP limiter shares one bucket.
- **Workable webhook.** It currently 419s on CSRF. Exempt it only when its handlers stop being
  stubs, and add replay protection at the same time.
- **Workable uploads.** File questions accept any type, and cover letters have no length cap.
- **Rate limiter when Redis is down.** `RATE_LIMIT_FAIL_OPEN=false` (the default) means a Redis
  outage turns every login into a bare 500. Failing closed is right, but render a proper "try again
  shortly" page and alert on it.
- **Reverb URL is compiled into the build.** The committed bundle and the CSP both point at
  `ws://localhost:8080`. In production that is a dead socket and a console error on every page.
  Build with production `VITE_REVERB_*` values in the deploy, not locally.
- **Code style.** There is no `pint.json`, and existing files don't pass Pint's default preset. Pick
  a preset, run it once in a commit of its own, then enforce it in CI.

### P3: UI consistency

- **Design tokens.** About 417 raw `font-size` values, about 20 border-radius values with no token,
  about 26 ad-hoc breakpoints, and 117 raw hex colours in `app.css`. Add radius and breakpoint tokens
  and migrate by screen, not all at once.
- **Control heights.** Buttons are 40px and inputs 44px. 16 `<select class="nw-input">` should be
  `nw-select`.
- **Job-card badge.** `.nw-badge--type` is about 1.4:1 contrast, and the job-card identity panel is
  light-mode only. Replace both with `x-status-badge` tones.
- **Busy state on submit.** Most submit buttons give no pending state (job form, settings, team
  invite). Add a global submit handler that sets `aria-busy` and `disabled`.
- **Error summary component.** "First error only" notices are copied into about 14 views. Build one
  `<x-form.error-summary>`.
- **Settings page fields.** It hand-rolls about 20 error paragraphs; move it to `x-input-*`.
- **Mobile search.** At 390px the topbar search placeholder is cut off ("Searc…").
- **Empty states.** List empty states ignore active filters ("No jobs yet" while a search is
  active).
- **Modals.** The profile checklist modal has no label. The interview template dialog bypasses
  `x-modal`.
- **Onboarding.** Two parallel flows (legacy and v2) with duplicated CSS. Retire one.

## Readiness for subscriptions

Where plan limits will plug in, and whether each spot is ready:

| Limit | Where it plugs in | Ready? |
|---|---|---|
| Active jobs | Job publish | **No.** Needs the P1 lifecycle service first. |
| Seats | `OrganizationTeamService::invite/accept/updateMember`, `OrganizationProvisioner` | Yes. Each already holds an org row lock. |
| Applicant cap | `ApplicationFormService::submit` | **No.** Needs an exclusive lock (P1.3). |

Recommended shape: one `PlanLimits` module (`assertCan($organization, 'active_jobs' | 'seats' |
'applicants')`), called inside those locked transactions. Nothing else in the app should know
about plans.

## Leave alone (well designed)

- `PipelineTransitionService` and the `CandidatePipelineStage` state machine.
- The `OrganizationScope` and `BelongsToOrganization` tenancy guard. It fails closed.
- `OrganizationTeamService`: locking and invitation security.
- `ApplicationFormService::submit`: idempotency and file clean-up.
- The transactional notification outbox and `WorkspaceUpdateBroadcaster`.
- File preview and download: magic-byte checks, `nosniff`, policy checks.
- Verification codes and tokens: HMAC-hashed, attempt-limited, compared with `hash_equals`.
- The Workable integration actions.
