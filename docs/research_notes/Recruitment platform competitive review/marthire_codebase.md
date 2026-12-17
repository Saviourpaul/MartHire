# Marthire: implementation map (codebase review)

- **Repository:** `C:\Users\Saviour Paul\Herd\NearbyWorks`, branch `staging`, HEAD `8329900` ("wired pricing blade"), reviewed 2026-12-14.
- **Method:** read-only. I read the code, routes, migrations and docs. Schema and relations came from `php artisan model:show` against the local MySQL database. I ran the PHP tests against in-memory SQLite, and visited the local app with Playwright (Chrome) using seeded test accounts. No project file was modified.
- **Paths:** all paths below are relative to the repository root. `web.php:N` means `routes/web.php` line N.
- **Status labels:** **Complete** = routed, has a UI and has tests. **Partial** = works, but with material gaps. **Stub** = schema, permission or code exists with no usable flow. **Missing** = no code.
- **Uncommitted work:** the in-progress Polar.sh billing work is described separately in [section 10](#10-in-progress-polarsh-billing-uncommitted-working-tree). Everything else describes committed code.

---

## 1. Tech stack, front end, auth, authorization, tenancy, queues, realtime, mail

### Stack
- **Back end:** Laravel 12 on PHP ^8.2 (`composer.json`). The local CLI is XAMPP PHP 8.2.12, while CI uses PHP 8.5 (`.github/workflows/laravel.yml:17`).
- **Runtime packages:** `laravel/reverb`, `laravel/socialite`, `nnjeim/world` (countries, states, cities), `giggsey/libphonenumber-for-php`, `sentry/sentry-laravel`, `predis/predis`, `symfony/html-sanitizer`. Uncommitted additions: `polar-sh/sdk`, `spatie/laravel-webhook-client`, `standard-webhooks/standard-webhooks`.
- **Dev packages:** Pest 3, `laravel/breeze` (used only as scaffolding: the `Auth/*` controllers are Breeze-derived and heavily customised), `laravel/boost`, Pint, Sail.
- **Front end:** server-rendered **Blade + Alpine.js 3 + Vite 6 + Tailwind 3** (`@tailwindcss/forms`; `@tailwindcss/vite` 4 is also installed). There is **no Livewire and no Inertia**.
  - **Styling:** a custom `nw-*` CSS design system lives in `resources/css/*` (for example `nw-pricing.css` and `nw-onboarding-v2.css`).
  - **JS libraries:** `quill` (job description editor), `pdfjs-dist` (in-browser PDF rendering for candidate review), `libphonenumber-js`, `laravel-echo` + `pusher-js` (Reverb client), `@sentry/browser`.
  - **JS modules:** 29 Alpine/ES modules in `resources/js/` (for example `live-tables.js`, `realtime-workspaces.js`, `candidate-review.js`, `job-form.js`, `form-wizard.js`, `candidate-resume-autofill.js`).
  - **Build output:** Vite builds into `public/asset/marthire/build/` (`docs/candidate-review-workspace.md`).
- **Views:** 148 Blade files.
  - **Folders under `resources/views/`:** `admin/`, `auth/`, `client/` (job seeker), `organisations/` (employer: `candidates/`, `careers/`, `interviews/`, `jobs/`, `onboarding/`, `team/`), `components/` (about 38 anonymous components, plus `form/` and `table/` sub-folders), `emails/`, `layouts/`, `legal/`, `notifications/`, `organization-demo/`, `profile/`, `settings/`, `team-invitations/` and `vendor/mail`.
  - **Public pages:** these are top-level views with PascalCase names (`Home`, `Jobs`, `JobDetail`, `Apply`, `Pricing`, `About`, `ContactUs`, `HowItWorks`, `Services`).
- **"Live tables":** `app/Support/LiveTables.php` and `resources/js/live-tables.js` re-fetch server-rendered Blade fragments (`@fragment`) for tables and dashboards. Reverb invalidation events tell the client which fragments to refresh (see *Realtime* below).

### Authentication
- **Approach:** custom, Breeze-derived. Routes are in `routes/auth.php`; there is **no Fortify and no Jetstream**.
- **Email and password:**
  - `RegisteredUserController` always creates **Applicant** accounts (`app/Http/Controllers/Auth/RegisteredUserController.php:57`).
  - Login is throttled (`AbuseGuard` / `RateLimitServiceProvider`).
  - A session `auth.version` check (`app/Http/Middleware/EnsureAuthenticationVersion.php`) enables "log out everywhere".
- **Socialite: Google only.**
  - Routes: `routes/auth.php:26-30`.
  - First sign-in creates an **Applicant** (`app/Http/Controllers/GoogleAuthController.php:124-131`). Existing employers keep their stored role.
- **Email verification:** a **6-digit code**, not a link.
  - Code: `app/Services/EmailVerificationService.php:37`, `app/Notifications/VerifyEmailCode.php`.
  - Route: `routes/auth.php:57` (`POST verify-email`).
- **2FA / TOTP:** **missing**. No TOTP or 2FA code exists (grep for `two_factor|totp|2fa` returns nothing relevant).
- **Step-up confirmation for sensitive actions:** `app/Services/SecurityChallengeService.php`.
  - Password-based accounts re-enter their password.
  - Google-only accounts must use an **emailed code**. But `SecurityChallengeController` (which issues that code) and `SecuritySessionController` are **not routed** (see section 6).
- **Organization accounts cannot self-register.** They are created through the demo-request workflow:
  1. Admin approval.
  2. A signed setup link (`OrganizationDemoSetupController`, `web.php:87-97`).
  3. `OrganizationProvisioner`, then onboarding.
- **Auto-provisioning:** `InitializeOrganizationContext` auto-provisions an organization for any verified, active `organization`-role user who has no membership (`app/Http/Middleware/InitializeOrganizationContext.php:36-42`).

### Authorization
- **Two layers, both custom. No Spatie permission package.**
  1. **Platform role:** `users.role` holds `admin`, `organization` or `applicant` (`app/Enums/UserRole.php`). It is enforced by the `role:` middleware alias (`app/Http/Middleware/EnsureUserHasRole.php`, registered at `bootstrap/app.php:46-50`).
  2. **Organization role:** `organization_members.role` holds `owner`, `hr_manager`, `recruiter`, `hiring_manager` or `interviewer` (`app/Enums/OrganizationRole.php`). A **hard-coded permission matrix** maps roles to 19 permission strings (`app/Support/OrganizationPermissions.php:18-24`).
- **Job-level scoping:**
  - Owner and HR Manager see every job.
  - Other roles see only jobs where they are a `JobPostMember` (`OrganizationPermissions.php:56-84`).
  - Interviewers see only candidates who have reached Interview (`OrganizationPermissions.php:97-111`).
- **Policies:** `JobPolicy`, `ApplicationFormPolicy`, `InterviewPolicy`, `OrganizationPolicy`, `OrganizationMemberPolicy` and `CandidateMessagePolicy` (`app/Policies/`). They delegate to `OrganizationPermissions::can()`.
- **Gates:** `send_candidate_email`, `manage_email_templates` and `demo_requests.review` (`app/Providers/AppServiceProvider.php:83-87`).
- **`@can` usage in Blade:** 14 occurrences, mainly in `organisations/candidates/*`, `organisations/jobs/*` and `organisations/team/index`.
- **Inline role checks remain** in many controllers and views. This conflicts with the owner's standing rule; see section 6.
- **Permission scaffolding without features:** these permissions are defined, and policy methods exist (`ApplicationFormPolicy::addNote/submitEvaluation/viewEvaluations/createTask/assign`), but **no models, routes or UI** use them:
  - `add_notes`
  - `submit_evaluations`
  - `view_all_evaluations`
  - `create_tasks`
  - `own_tasks`
  - `assign_candidates`

### Multi-tenancy
- **Model:** single database, row-level tenancy by `organization_id`.
- **Global scope:** the `BelongsToOrganization` trait (`app/Models/Concerns/BelongsToOrganization.php`) adds `OrganizationScope`. It also blocks creating a record for, or moving a record to, another organization.
- **Tenant-scoped models:** `ActivityLog`, `ApplicationDocument`, `ApplicationForm`, `ApplicationStatusHistory`, `CandidateMessage`, `Interview`, `Job`, `JobPostMember`, `OrganizationMember`, `TeamInvitation`.
- **Not scoped despite having `organization_id`:** `EmailTemplate`, `OrganizationSetting`, `WorkflowNotification`, and the uncommitted `OrganizationSeat`.
- **Context:** `app/Support/OrganizationContext.php` (request-scoped) is set by `InitializeOrganizationContext`, which is appended to the `web` middleware group (`bootstrap/app.php:41`).
  - The active organization is read from `session('active_organization_id')`, falling back to the first active membership.
  - **Non-organization users** (applicants, admins, guests) get `allowsUnscopedAccess = true` (`InitializeOrganizationContext.php:27-31`). For them, isolation depends on explicit `where` clauses and policies.
  - A user can belong to several organizations, but the switcher (`OrganizationContextController`) is **not routed**, so there is no UI to switch.
- **Route-model bindings deliberately bypass the scope.** `applicationForm`, `job`, `interview`, `organizationMember`, `applicationDocument` and `candidateMessage` are bound unscoped (`web.php:52-82`), and policies re-check ownership afterwards.

### Queues, scheduler and outbox
- **Queue:** `QUEUE_CONNECTION=database` locally. `composer dev` runs `queue:listen` and `reverb:start` (`composer.json` scripts).
- **Job classes:** `app/Jobs/*`, covering welcome and verification emails, candidate interview email, workflow notification email, deletion warnings, file purge, and Workable sync and submit.
- **Durable outboxes:**
  - `notification_email_outbox`, drained every minute (`routes/console.php:13`).
  - Workable `job_applications`, dispatched every minute (`routes/console.php:12`).
- **Other scheduled commands:** `workable:sync` every 30 minutes, `accounts:process-inactivity` every 15 minutes, and `job-applications:purge-failed` daily (`routes/console.php:11-15`).
- **Not scheduled:** `jobs:close-expired` (`app/Console/Commands/CloseExpiredJobs.php`). Expired jobs are hidden through the `acceptingApplications` scope but never closed.

### Broadcasting (Reverb)
- **One event:** `app/Events/WorkspaceUpdated.php` (`ShouldBroadcastNow`, private channel, payload = topics + toast message). It is an **invalidation signal**: clients re-fetch authorized HTML fragments.
- **Producer:** `app/Services/WorkspaceUpdateBroadcaster.php`, with `admins()`, `organization()`, `applicant()` and `user()` targets, dispatched after commit.
- **Channels:** `App.Models.User.{id}`, `admins` and `organizations.{organization}` (`routes/channels.php:8,13,17`). The organization channel requires an active membership.
- **Client:** `resources/js/echo.js`, `realtime-workspaces.js`, `notification-sound.js`. There is also a notification sound preference (`docs/realtime/*`).

### Notifications and mail
- **In-app notifications:** the `notifications` table is extended with `scope`, `category`, `organization_id`, `subject_*`, `event_key` and `schema_version` (`app/Models/WorkflowNotification.php`).
- **Notification events:** `app/Services/WorkflowNotificationService.php` covers application submitted and status changed, interview responded and lifecycle, candidate email sent and failed, job suspended, organization access changed, applicant registered and updated, demo request submitted, and password updated.
- **Categories:** 12 (`app/Enums/NotificationCategory.php`). Users toggle email per category (`NotificationPreference`), and organization members per membership (`OrganizationMemberPreference`).
- **Inbox routes:** `web.php:323-329` (index, preview, unread count, mark read).
- **Mail:**
  - Mailables: `CandidateInterviewEmail`, `WelcomeEmail`, `WorkflowAlertMail`.
  - Notifications: `VerifyEmailCode`, `SecurityChallengeCode`, `TeamInvitationNotification`, `OrganizationDemoRequestEmail`, `OrganizationDemoSetupInvitation`, `AccountSecurityNotice`.
  - Branded Markdown theme: `resources/views/vendor/mail/html/themes/marthire-theme.css`.
  - The sender name and address can be overridden from platform settings (`AppServiceProvider.php:66-76`).
  - A local-only email preview route exists (`web.php:362-426`).
- **SMS:** **missing**. The admin report itself lists "SMS gateway not configured" (`app/Services/AdminReportService.php:484`).

---

## 2. Domain model

Fields come from `php artisan model:show` (live schema). Timestamps are omitted. Bold marks key columns.

| Model (table) | Key fields | Relationships |
|---|---|---|
| **User** (`users`) | **role** (admin, organization, applicant), **status** (active, suspended, pending), name, first_name, last_name, email, google_id, phone (+country, dial code, national number), date_of_birth, nationality, state_of_origin, local_government_area, address, country_code, country, state, city, profile_image_path, email-verification code fields, authentication_version, last_login_at, deleted_at (soft deletes) + uncommitted `polar_*`, `subscription_*` | hasMany Job (`employer_id`), ApplicationForm, OrganizationMember, JobPostMember, NotificationPreference; belongsToMany Organization; hasOne ApplicantProfile, CandidateJobPreference, UserPreference, UserIdentificationDocument; morphMany notifications |
| **Organization** (`organizations`) | name, **slug** (route key) + uncommitted `polar_customer_id`, `polar_subscription_id`, `polar_product_id`, `subscription_status`, `subscription_ends_at` | hasOne OrganizationSetting; hasMany OrganizationMember, TeamInvitation, Job, ActivityLog, OrganizationSlugAlias, OrganizationSeat (uncommitted) |
| OrganizationMember (`organization_members`) | organization_id, user_id, **role**, **status** (active, suspended), deleted_at | belongsTo User, Organization; hasOne OrganizationOnboardingProgress; (OrganizationMemberPreference via `organization_member_id`) |
| OrganizationSetting | company_logo_path, about, careers_url, public contact email and phone, interview defaults (timezone, contact), default_employment_type, default_application_instructions, industry, organization_size, brand_primary_color, brand_accent_color, version | belongsTo Organization |
| OrganizationOnboardingProgress | current_step, recruitment_focus, completed_steps, skipped_steps, completed_at, dismissed_at | belongsTo OrganizationMember |
| OrganizationMemberPreference | new_application_email, interview_response_email, candidate_email_failure_email, organization_moderation_email | belongsTo OrganizationMember |
| TeamInvitation | organization_id, email, role, token_hash, expires_at, status, invited_by, accepted_at, declined_at | belongsTo Organization, User (invitedBy) |
| OrganizationSlugAlias | organization_id, slug | belongsTo Organization |
| **Job** (`job_posts`) | organization_id, employer_id (creator), title, **slug**, description (sanitised HTML), company, category, location (legacy), country_code, employment_type, workplace_type, logo, start_date, due_date, **status** (draft, open, closed, suspended), suspended_at, suspended_by, suspension_reason, requires_identity_document, identity_requirement_reason | belongsTo Organization, User (employer, suspendedBy); hasMany JobPostMember, JobScreeningQuestion, ApplicationForm; hasManyThrough OrganizationMember (teamMembers) |
| JobPostMember (`job_post_members`) | organization_id, job_id, user_id | belongsTo Job, User, Organization |
| JobScreeningQuestion | job_id, question_key, type (short_text, long_text, single_select, multi_select, yes_no), prompt, options, is_required, position (at most 15 per job, `ValidatesJobScreeningQuestions.php:16`) | belongsTo Job |
| **ApplicationForm** (`application_forms`) | organization_id, job_id, user_id, **reference** (public route key), **status** (submitted, shortlisted, interview, selected, rejected), submitted_at, snapshot fields (first, middle and last name, email, phone parts, nationality, date_of_birth, gender, marital_status, state_of_origin, local_government_area, address, country, state, city, profile_image_path), reviewed_by, reviewed_at, employer_remarks | belongsTo Job, User (applicant, reviewer), Organization; hasMany ApplicationDocument, ApplicationScreeningAnswer, ApplicationStatusHistory, Interview, CandidateMessage, ActivityLog |
| ApplicationDocument | document_type (resume, education, national ID, passport, driver's licence, voter's card, other ID, legacy), document_name, document_number, file_path (private disk), original_name, mime_type, size, issuing_country_code, legacy status, reviewed_by, employer_remarks | belongsTo ApplicationForm, UserIdentificationDocument, Organization |
| ApplicationScreeningAnswer | application_form_id, question_key, type, prompt, options, is_required, position, answer (question snapshot) | belongsTo ApplicationForm |
| ApplicationStatusHistory | from_status, to_status, changed_by, remarks | belongsTo ApplicationForm, User, Organization |
| ActivityLog (immutable) | organization_id, application_form_id, actor_id, type, payload | belongsTo ApplicationForm, User, Organization |
| **Interview** | organization_id, application_form_id, mode (online, onsite), platform (Google Meet, Zoom, Teams, other), meeting_link, venue_name, address, directions, what_to_bring, instructions, contact_name, contact_phone, start_at, end_at (UTC), timezone, status (scheduled, rescheduled, cancelled, completed), candidate_response, responded_at, version. **No interviewer or panel columns.** | belongsTo ApplicationForm, Organization; hasMany CandidateMessage |
| CandidateMessage | interview_id, application_form_id, email_template_id, sent_by, type, interview_version, to/from/reply-to, rendered subject/body/html, confirm_url, decline_url, status (queued, sent, failed), attempts, timestamps, provider_message_id | belongsTo Interview, ApplicationForm, EmailTemplate, User, Organization |
| EmailTemplate | organization_id (null = system), type (interview_online, interview_onsite, interview_reschedule, interview_cancel), name, subject, body, is_active, is_system, system_key | belongsTo Organization, User |
| ApplicantProfile | user_id, professional_headline, about, resume_path (private), resume metadata | hasMany CandidateProfileEmployment, CandidateProfileEducation, CandidateProfileSkill, CandidateProfileLink; hasOne CandidateSelfIdentification |
| CandidateProfileEmployment, Education, Skill, Link | company, title, location, employment_type, dates, is_current, description / institution, qualification, field_of_study, dates / name / platform, url | belongsTo ApplicantProfile |
| CandidateSelfIdentification | gender_identity, disability_status, disability_details (**encrypted casts**) | belongsTo ApplicantProfile |
| CandidateJobPreference | job_alert_frequency (off, daily, weekly), profile_visible_to_employers, preferred_roles, preferred_locations, preferred_job_type, preferred_workplace, salary_min, salary_max | belongsTo User |
| UserIdentificationDocument | document_type, file_path, original_name, mime_type, size, issuing_country_code | belongsTo User; hasMany ApplicationDocument |
| UserPreference / NotificationPreference | theme, timezone, notification_sound_enabled / category, email_enabled | belongsTo User |
| WorkflowNotification (`notifications`) / NotificationEmailOutbox | see section 1 / status, attempts, available_at, locked_until, sent_at | outbox belongsTo notification |
| SecurityChallenge, AccountDeletionLifecycle, SettingsAuditEvent | step-up codes (hashed) / inactivity and closure lifecycle incl. purge_paths / settings audit | belongsTo User |
| OrganizationDemoRequest / OrganizationDemoRequestEvent | contact, company, business_email, hashes, phone, size, industry, status (7 states), onboarding_status, assigned admin, setup token hash and expiry, follow-up token, risk_flags, possible_duplicate_of_id, converted user and organization / event, details | belongsTo User (admin, reviewer, converted), Organization; hasMany events |
| PlatformSetting (single row, id=1) | display_name, mail_from, support contacts, logos, public_registration_enabled, social URLs | belongsTo User (updatedBy) |
| **Company** (Workable account) | name, slug, subdomain, api_token (**encrypted**), scopes, apply_mode, credentials_status, last_synced_at | hasMany JobPosting (and SyncRun) |
| JobPosting (`job_postings`, imported) | company_id, shortcode, title, department, workplace_type, location and locations (JSON), salary, content_html, status, apply_supported, … | belongsTo Company |
| JobApplication (Workable outbox) | job_posting_id, idempotency_key, email, names, status, attempts, payload (**encrypted:array**), schema_hash, workable_candidate_id, consent_version, consented_at, dispatch lease fields | belongsTo JobPosting |
| SyncRun | company_id, started_at, finished_at, status, fetched, created, updated, closed, error | belongsTo Company |
| OrganizationSeat (**uncommitted**) | organization_id, email, status (pending, active, revoked), granted_at | belongsTo Organization |
| `slug` (`slugs`) | title, slug | **orphan model** (`app/Models/slug.php`, no references) |

### Entity relationships

```
Organization 1-* OrganizationMember *-1 User           (role: owner|hr_manager|recruiter|hiring_manager|interviewer)
Organization 1-1 OrganizationSetting ; 1-* OrganizationSlugAlias ; 1-* TeamInvitation ; 1-* EmailTemplate (+ system templates with null org)
OrganizationMember 1-1 OrganizationOnboardingProgress ; 1-1 OrganizationMemberPreference
Organization 1-* Job(job_posts) 1-* JobPostMember *-1 User   (per-job hiring team; drives job visibility for non-owner roles)
Job 1-* JobScreeningQuestion
Job 1-* ApplicationForm *-1 User(applicant)          (one application per user per job; snapshot of applicant data)
ApplicationForm 1-* ApplicationDocument *-0..1 UserIdentificationDocument
ApplicationForm 1-* ApplicationScreeningAnswer ; 1-* ApplicationStatusHistory ; 1-* ActivityLog
ApplicationForm 1-* Interview 1-* CandidateMessage *-0..1 EmailTemplate
User(applicant) 1-1 ApplicantProfile 1-* {Employment, Education, Skill, Link} ; 1-1 CandidateSelfIdentification
User 1-1 CandidateJobPreference ; 1-1 UserPreference ; 1-* NotificationPreference ; 1-* notifications 1-* NotificationEmailOutbox
User 1-* SecurityChallenge ; 1-* AccountDeletionLifecycle
OrganizationDemoRequest 1-* OrganizationDemoRequestEvent ; OrganizationDemoRequest -> converted User + Organization
Company(Workable) 1-* JobPosting 1-* JobApplication(outbox)   -- separate, parallel job/application system
Company 1-* SyncRun
[WIP] Organization 1-* OrganizationSeat (keyed by email, not linked to OrganizationMember)
```

**Domain observation.** There are **two parallel job and application systems**:

- Native `Job` + `ApplicationForm` (the employer ATS).
- Imported Workable `JobPosting` + `JobApplication` (relayed to Workable through an outbox).

They are merged only at presentation level by `PublicJobService` (`app/Services/PublicJobService.php:42-63`), which prefixes IDs with `native:`.

---

## 3. Employer / organization features

| # | Area | Status | Evidence (routes, controllers, views) | Notes |
|---|---|---|---|---|
| 3.1 | Org registration (demo request, approval, setup) | **Complete** | `web.php:87-97,189-200`; `OrganizationDemoRequestController`, `Admin/OrganizationDemoRequestController`, `OrganizationDemoSetupController`, `OrganizationDemoFollowupController`; `app/Services/OrganizationDemoRequestService.php` (597 lines), `OrganizationDemoRiskAssessment.php`; views `organization-demo/*`, `admin/demo-requests/*`; `tests/Feature/OrganizationDemoRequestWorkflowTest.php`; `docs/organization-demo-request-workflow.md` | Sales-led only: honeypot, duplicate fingerprinting, flags for public email providers, 7-state admin review, guided demo through an external booking URL, signed one-time setup link. **No self-serve employer sign-up** (pricing CTAs go to applicant registration; see section 5). |
| 3.2 | Onboarding wizard | **Complete (duplicated)** | `web.php:241-260`; `OrganizationOnboardingController` (415 lines) with `show()` (lines 33-112) **and** `showV2()` (115-201); views `organisations/onboarding/{show,stage,v2}.blade.php`; `OrganizationOnboardingService`; `tests/Feature/Organizations/OrganizationOnboardingTest.php` | Steps: welcome (recruitment focus), profile (logo, about, industry, size, brand colours), team invitations, finish. A v1 wizard and a "v2 spike" wizard are both routed against the same POST handlers (`.codeartsdoer/onboarding-spike-todo.md`). |
| 3.3 | Workspace and team management | **Complete (single-org UI)** | `web.php:290-295` (`organisations.team.*`), `web.php:157-163` (public invitation accept and decline); `OrganizationTeamController`, `TeamInvitationController`, `OrganizationTeamService` (last-owner and escalation guards); `organisations/team/index.blade.php`; tests `TeamManagementTest.php`, `TeamInvitationFlowTest.php` | Invite by email and role, change role or status, remove. Multi-org membership is supported in data, but the **org switcher is unrouted** (`app/Http/Controllers/OrganizationContextController.php`). |
| 3.4 | Organization settings and careers page | **Partial** | `web.php:330-331` (`settings.organization.update`) through `OrganizationSettingsController` / `OrganizationSettingsService`; public careers page `web.php:122` through `PublicOrganizationCareerController`, `organisations/careers/show.blade.php`; slug aliases (`OrganizationSlugAlias`) | Logo, about, contact, interview defaults, brand colours. The careers page lists open roles. No custom domain, no embeddable widget, no job board syndication or job feeds. |
| 3.5 | Job creation and editing | **Complete** | `web.php:299-307`; `JobController::create/store/edit/update` (`app/Http/Controllers/JobController.php:99-315`); `StoreJobRequest`, `UpdateJobRequest`; `organisations/jobs/{index,create,edit,show,_form}.blade.php`; `resources/js/job-form.js` (Quill, autosave to localStorage, unsaved-changes guard); `app/Support/JobDescription.php` (server-side sanitiser); tests `JobManagementTest.php`, `JobStatusDraftTest.php` | Fields: title, rich description, company, category, country (World ISO2), employment type, workplace type, logo, start and due dates, identity-document requirement with reason, **up to 15 screening questions** (5 types). Missing: departments, hiring-plan or requisition approvals, salary fields, templates or cloning, multi-location, job boards. |
| 3.6 | Job publishing and statuses | **Partial** | `JobStatus` enum (draft, open, closed, suspended); `JobController::close/destroy` (`:316-391`); public board `web.php:120-122` through `PublicJobController` / `PublicJobService`; `tests/Feature/Jobs/*` | Draft vs publish on save; close; delete; admin suspension. The deadline (`due_date`) hides jobs, but the `jobs:close-expired` command exists and is **not scheduled** (`routes/console.php`). No scheduled publishing, internal-only jobs, or external distribution (Indeed, LinkedIn and so on). |
| 3.7 | Per-job hiring team | **Complete** | `web.php:303` `JobTeamController::update`; `JobPolicy::manageTeam`; `JobPostMember` | Assignment drives visibility for recruiter, hiring manager and interviewer roles (`OrganizationPermissions.php:56-84`). |
| 3.8 | Candidate applications and applicant management | **Complete (basic)** | `web.php:267-270`; `OrganizationApplicationController::applied/export/show/movePipeline`; `organisations/candidates/index.blade.php`, `show.blade.php` + `partials/*`; `CandidateReviewService`; tests `CandidateManagementTest`, `CandidateReviewWorkspaceTest`, `CandidatePresentationTest`, `CandidateDocumentWorkspaceTest` | Paginated live table with stage, job and text-search filters, CSV export (formula-injection sanitised, `app/Support/CsvCellSanitizer.php`). Review workspace: submission snapshot, screening answers, documents, activity timeline (latest 50), stage move with remarks. **No bulk actions, no kanban board, no tags, no ratings, no duplicate detection or merge, no manual candidate add or CV import.** |
| 3.9 | ATS pipeline and stages | **Partial (fixed)** | `app/Enums/CandidatePipelineStage.php:16-25`; `app/Services/PipelineTransitionService.php` (row locks, history, audit, notifications); `CandidateSelectionService` (selection requires a completed interview plus explicit confirmation); `MoveCandidatePipelineRequest`; `CandidateSelectionWorkflowTest.php` | **One global, hard-coded, linear pipeline:** Submitted → Shortlisted → Interview → Selected, with Rejected available from any non-terminal stage. Stages cannot be skipped. **Not customizable per organization or per job.** No Offer or Hired stages, no disqualification reasons taxonomy, no stage-change automations. |
| 3.10 | Candidate search, filter and sourcing | **Stub / minimal** | Filters `stage`, `job`, `search` only (`OrganizationApplicationController.php:206-231`) | No talent pool, CRM or sourcing, no search across profiles or skills or résumé text. `candidate_job_preferences.profile_visible_to_employers` is stored, but **no employer-side talent search uses it**. |
| 3.11 | CV / résumé management and candidate profiles | **Partial** | Private documents: `ApplicationDocumentPreviewController`, `ApplicationDocumentDownloadController` (`web.php:174-177`), `ApplicationDocumentFileService`; in-browser PDF.js viewer (`resources/js/candidate-review.js`, `candidate-pdf*.js`); `docs/candidate-review-workspace.md` | Authorized, logged, `no-store` preview and download with byte-signature MIME checks. The employer sees the **per-application snapshot**, not a unified cross-job candidate profile. **No server-side résumé parsing or indexing.** |
| 3.12 | Interview scheduling | **Partial** | `web.php:277-288`; `OrganizationInterviewController` (create, store, preview, edit, update, cancel, complete, retry); `InterviewService`, `CandidateMessageService`, `InterviewTemplateRenderer`; `organisations/interviews/*`, `interviews/_details`; candidate response via signed links `web.php:167-172` (`InterviewResponseController`); test `CandidateInterviewWorkspaceTest.php` | Online (manual meeting link) or onsite, timezone-aware (stored in UTC), optimistic versioning, reschedule and cancel emails, candidate confirm or decline, delivery and failure tracking with retry. **No calendar integration** (`docs/integrations/organization-google-calendar-meet-implementation.md` is a plan only), **no interviewer or panel assignment** (no columns on `interviews`), no availability or self-scheduling, no .ics attachment. |
| 3.13 | Collaboration, roles and permissions | **Partial** | 5 roles × 19 permissions hard-coded (`OrganizationPermissions.php:18-24`); policies | Roles are fixed (no custom roles). No @mentions, comments, notes, tasks or assignment (permissions exist, features do not). |
| 3.14 | Evaluation, scorecards, feedback, decisions, offers | **Missing (decision partial)** | Only the stage transition plus a free-text `remarks` (`ApplicationStatusHistory.remarks`) and the Selected stage | No scorecards, interview kits, ratings, feedback forms, offer letters or approvals, or e-signature. |
| 3.15 | Analytics, reporting and dashboards | **Partial** | `web.php:261-262`; `OrganizationDashboardController` + `OrganizationDashboardService` (metrics: total and open jobs, applicants, applications by stage; jobs and applications time series over 12 months, 30 days or 7 days; top jobs) | No time-to-hire, source tracking, funnel conversion, EEO or diversity reports, or custom reports. The admin `ReportController` is **unrouted** (`app/Http/Controllers/Admin/ReportController.php`). |
| 3.16 | Notifications, emails and communication | **Partial** | `WorkflowNotificationService`, in-app inbox + Reverb toasts; organization interview email templates `web.php:274-275` (`OrganizationEmailTemplateController`, `organisations/email-templates`, `resources/js/organization-email-template-studio.js`); `OrganizationEmailTemplatesTest.php` | Templates cover **only the 4 interview message types**. No free-form candidate email or two-way inbox, no rejection or offer templates, no SMS, no email sync. |
| 3.17 | Automation and AI | **Missing** | Grep finds no AI or LLM SDKs. The only "autofill" is client-side regex text extraction from a résumé file on the job seeker profile (`resources/js/candidate-resume-autofill.js`, `resources/js/app.js:150-200`) | No workflow rules, auto-reject or knockout questions, AI screening or matching, or job description generation. The pricing page advertises "Model Context Protocol (MCP)" access; no MCP server exists in the app. |
| 3.18 | Billing, plans and seats | **Stub (uncommitted, broken)** | See [section 10](#10-in-progress-polarsh-billing-uncommitted-working-tree) | No plan limits are enforced anywhere (grep for job-post or applicant caps returns nothing). |
| 3.19 | Integrations | **Partial** | Workable ingest + apply relay: `app/Integrations/Workable/*`, `app/Actions/Workable/*`, `app/Jobs/Workable/*`, commands `workable:add-company|sync|dispatch-applications`, `WorkableWebhookController` (`web.php:139`), `README.md` | README: "A real Workable subdomain, token and live-response fixtures are still pending." A Greenhouse ingest is specified only (`docs/superpowers/specs/2026-10-24-greenhouse-integration-design.md`); there is **no Greenhouse code**. |
| 3.20 | Admin / super-admin back office | **Partial** | `web.php:184-238`; `Admin/AdminDashboardController` (+ analytics, active users), `Admin/JobManagementController` (open, closed or suspended lists, suspend with reason, delete), `Admin/UserManagementController` (639 lines: organizations, applicants, admins and suspended lists, CSV exports, create, update role and status, suspend, activate, delete, send reset, preview and download applicant résumé and ID), `Admin/AccountDeletionController`, `Admin/OrganizationDemoRequestController`; social links `web.php:332-333` | Unrouted: `PlatformSettingsController::edit/update/mail/permissions/templates/updateTemplate`, `Admin/ReportController`. No impersonation, organization-level (as opposed to user-level) management, plan management, or audit-log viewer. |

---

## 4. Job seeker features

| # | Area | Status | Evidence | Notes |
|---|---|---|---|---|
| 4.1 | Registration and onboarding | **Complete** | `routes/auth.php:15-30`; `RegisteredUserController` (applicant only), `GoogleAuthController`; 6-digit email code; `tests/Feature/Auth/*`; profile checklist (`ApplicantProfileChecklistService`, `components/applicant-profile-checklist.blade.php`) | Fields: first name, last name, email, password. |
| 4.2 | Profile | **Complete** | `web.php:338-353`; `ProfileController`, `ApplicantProfileController`, `ApplicantProfileService`; `profile/edit.blade.php`; `tests/Feature/ApplicantProfile/ApplicantProfileSectionsTest.php` | Headline, about, links, skills, employment and education CRUD, encrypted optional self-identification (gender identity, disability), location (World cascade `web.php:358-359`), international phone. |
| 4.3 | CV upload and management | **Complete (single CV)** | `web.php:344-346` (store, download, delete résumé); `StoreApplicantResumeRequest`; private `local` disk | One résumé per profile. Client-side text autofill from PDF, DOCX, TXT or RTF (`candidate-resume-autofill.js`). No multiple CVs, no cover-letter library, no server-side parsing. |
| 4.4 | Job discovery, search and filters | **Partial** | `web.php:120-128`; `PublicJobController`, `PublicJobService::open()` (`app/Services/PublicJobService.php:42-63`); `Jobs.blade.php` (Alpine filters: keyword, location, category, employment types, workplace, sort); map/hero by country (`resources/js/hero-map.js`) | The board loads at most **90 newest native + 90 Workable** jobs and filters them **client-side**. No server-side search or pagination. The job detail page does emit `JobPosting` JSON-LD (`JobDetail.blade.php:26,48`). |
| 4.5 | Applying | **Complete** | Native: `web.php:123-126` `JobApplicationController::create/store`, `StoreApplicationFormRequest`, `ApplicationFormService` (488 lines), wizard `client/job-application.blade.php` + `partials/*`, `resources/js/form-wizard.js`, `application-form.js`. Workable: `web.php:131-136` `WorkableJobController::apply/store` + outbox. Tests: `tests/Feature/Jobs/NativeApplicationTest.php`, `tests/Feature/Workable/Apply*` | Multi-step wizard: personal, address, documents (résumé, ID, education), screening answers, review. Verified applicant account required. One application per job. The native flow shows a privacy notice but records **no explicit consent** (`client/job-application/partials/review.blade.php:11-14`). The Workable flow stores `consent_version` and `consented_at`. |
| 4.6 | Application tracking | **Partial** | `web.php:310-314`; `ClientDashboardController` (paginated applications), `JobApplicationController::show` → `client/application-show.blade.php` ("Application status", "Documents received"); live refresh through Reverb | Stage is shown. Interviews are not listed on the application page (they are handled by email with a signed link). Workable-relayed applications are not tracked in the dashboard (only `ApplicationForm`). |
| 4.7 | Saved jobs | **Missing** | Grep for `saved_job`, `bookmark` and `favorite` returns no model or route | |
| 4.8 | Job alerts | **Stub** | `candidate_job_preferences.job_alert_frequency` (off, daily, weekly) is editable (`web.php:335`, `CandidateJobPreferenceController`) | **No job or command sends alerts.** `JobAlertFrequency` is used only in forms. Dashboard "suggested jobs" are simply the 6 newest open jobs the user has not applied to, ignoring preferences (`ClientDashboardController.php:32-37`). |
| 4.9 | Interview invitations and responses | **Partial** | Email with signed confirm and decline links (`web.php:167-172`, `InterviewResponseController`); in-app notifications (`applicant_interview_update`) | No calendar file, no self-scheduling, no rescheduling request. |
| 4.10 | Status notifications | **Complete** | `WorkflowNotificationService::applicationStatusChanged` (line 78) → in-app + email outbox; per-category email opt-out (`web.php:319-320`) | |
| 4.11 | Messaging | **Missing** | Only one-way interview emails (`CandidateMessage`) | No candidate–employer messaging. |
| 4.12 | Account management and data deletion | **Partial** | `ProfileController::destroy` (`app/Http/Controllers/ProfileController.php:142-151`) → `AccountLifecycleService::close` (soft-delete + revoke; "Recruitment records may be retained"); inactivity deletion `accounts:process-inactivity` (applicants with no login for 30 days, warning at 7 days, `app/Console/Commands/ProcessApplicantInactivity.php:20-26`, scheduled `routes/console.php:14`); file purge `AccountDataPurgeService` | **Google-only accounts cannot obtain the emailed step-up code** because the challenge-issuing controller is unrouted. No self-service data export (DSAR). Password change is through a reset link (`routes/auth.php:70-72`). |

---

## 5. Public marketing site

Routes are at `web.php:84-111`. Every page is a static Blade view except the home page and the job board.

| Page | Route | View | Main sections (h1/h2 recorded live) |
|---|---|---|---|
| Home | `/` (`PublicJobController::home`) | `Home.blade.php` | H1 "One platform to manage Recruitment across African businesses, and international organizations."; "Recruitment without the manual chase"; "A complete recruitment workspace for every hiring stage"; "One platform for every recruitment workflow"; FAQ "Recruitment questions answered"; "Recruitment management made for organizations"; "How can our organization access Marthire?"; final CTA; 6 latest jobs |
| Jobs | `/jobs` (+ legacy `/workable-jobs`) | `Jobs.blade.php` | "Find the role that fits." + client-side filters + sign-up CTA |
| Job detail | `/jobs/{slug}` | `JobDetail.blade.php` | "About the role", apply CTA, "More roles you might like." |
| Pricing | `/pricing` (`Route::view`) | `Pricing.blade.php` | Monthly or yearly toggle, 3 plan cards, comparison accordions, FAQ, CTA |
| About | `/About` (capitalised URL) | `About.blade.php` | "Behind every opportunity, a person." and values sections |
| How it works | `/how-it-works` | `HowItWorks.blade.php` | "Build a structured workflow", "Centralize every application", "Guide candidates forward" |
| Request a demo | `/request-demo` | `organization-demo/create.blade.php` | Form: first and last name, business email, company, phone (country + number), organization size, honeypot `website` |
| Services | `/services` | `Services.blade.php` | "Bring every hiring step into clear view." (linked only from the footer) |
| Contact | `/ContactUs` | `ContactUs.blade.php` | Four audience blocks (hiring, job seekers, account help, general). **No contact form**: `StoreContactRequest` exists but is unrouted. |
| For job seekers | **no page**: the header link is an anchor `/#for-job-seekers`, and `/for-job-seekers` returns 404 | `Home.blade.php` section | |
| Legal | `/terms-of-service`, `/privacy-policy` | `legal/*` | Full ToS (includes "Fees and billing") and privacy policy (includes "Storage and retention") |

- **Navigation recorded live.** The header and footer below were captured from `/`.
  - **Header:** Browse jobs (`/workable-jobs`), How it works, Pricing, Request a demo, For job seekers (anchor), About, Contact Us, Log in, plus a "Request Demo" button.
  - **Footer:** social links (Facebook, X, Instagram, LinkedIn); Browse jobs; Job categories (anchor); For employers (anchor); For job seekers (anchor); Create an account; Log in; Services; How it works; About us; Contact us; Terms of Service; Privacy Policy.
- **Branding is inconsistent.** Titles say "MartHire" while the copy says "Marthire" (`docs/marthire-branding.md`).

### Pricing promises vs code

These come from `resources/views/Pricing.blade.php`. Plans: Free $0, Starter $19/month, Pro $129/month; yearly "save up to 21%".

| Promise on `/pricing` | In code? | Evidence |
|---|---|---|
| CTA "Create Account" / "Get Started" → `register?plan=free\|starter\|pro` | **Misleading**: registration creates an **Applicant** and ignores `plan`. Employers can only join through a demo request. | `RegisteredUserController.php:57`; grep for `plan` in `app/` finds nothing outside Polar |
| Active job post limits (1–2, 5, unlimited) | **Not enforced** | No limit logic in `JobController::store` or `StoreJobRequest` |
| Applicant cap (25–50 per job per month, 250 per month, unlimited) | **Not enforced** | No cap in `ApplicationFormService` |
| Team interviewers (owner only, up to 3, unlimited + role permissions) | Role permissions exist for everyone. **No seat limit is enforced.** Polar seats are WIP and unenforced. | `OrganizationPermissions.php`; section 10 |
| HR notifications: daily digest, real-time email + in-app, "multi-channel + custom routing/webhooks" | In-app + email per category exist. **No digest, no outbound webhooks, no custom routing.** | `WorkflowNotificationService`, `NotificationPreference` |
| SMS alerts (limited quota or high-volume, custom sender) | **Missing** | `AdminReportService.php:484` |
| Job ads / promotion (boost, ad credits, featured spotlight) | **Missing** | no model or route |
| Model Context Protocol (MCP) access (read-only to "enterprise + custom scopes, governance & SLA") | **Missing** in the app. `laravel/boost` is a dev-only MCP tool for developers, not a customer feature. | `composer.json` require-dev |
| "Payments are processed securely through Stripe" (FAQ) | **Contradicted**: the in-progress integration is **Polar.sh**, and no Stripe code exists | `app/Services/Polar/*` |
| Upgrade or downgrade, cancel from account settings, billing settings, yearly switch | **Missing UI**. The uncommitted JSON endpoints have no views. | `web.php:147-155`, section 10 |
| Nonprofit discount | Sales process only | – |

---

## 6. Code health: duplication, dead code, naming, fat controllers, N+1 risks, inline authorization, security

### Duplicated functionality
1. **Two job and application stacks.** Native `Job` (`job_posts`) + `ApplicationForm`, and Workable `JobPosting` (`job_postings`) + `JobApplication`, each with its own apply flow:
   - `JobApplicationController` (299 lines) / `ApplicationFormService`.
   - `WorkableJobController` (363 lines) / `app/Actions/Workable/*`.

   They share only the wizard JS (`docs/application-wizard.md`).
2. **Three public-board implementations.**
   - `PublicJobController` + `PublicJobService` is live.
   - `JobController::listings/browse/show/publicListingData` (`JobController.php:37-62, 407-440, 472-521`) is unrouted and renders the **non-existent** views `client.jobs-listings`, `Browse-jobs`, `job-details` and `client.job-details`.
   - `WorkableJobController::home/dashboard/index` (`WorkableJobController.php:40-64`) is unrouted; `view('dashboard')` does not exist.
3. **Onboarding v1 and v2.** Both are routed (`web.php:241-260`). `show()` and `showV2()` duplicate about 80 lines each (`OrganizationOnboardingController.php:33-201`).
4. **Parallel role systems.** `users.role` (platform), plus `organization_members.role` (tenant), plus `JobPostMember` (job), plus the uncommitted `organization_seats` (billing, by email). Seats are not linked to members (section 10).
5. **Repeated membership lookups.** `OrganizationMember::withoutGlobalScope(...)->where('user_id', …)->where('status','active')` appears in:
   - `InitializeOrganizationContext.php:33-41`
   - `OrganizationPermissions.php:34-36`
   - the `components.layout` view composer (`AppServiceProvider.php:97-100`)
   - `routes/channels.php:22-27`
6. **Repeated job-text search.** The `LIKE` search over `title/company/category/location/employment_type/description` is written twice in `JobController` (`:78-87` and `:491-503`).
7. **Validation drift.** `JobController::rules()` (`:442-464`) duplicates the `StoreJobRequest` and `UpdateJobRequest` rules and is unused.

### Dead or orphaned code
These were found by diffing public controller methods against `php artisan route:list --json`.

- **Unrouted controllers:**
  - `NotificationPreferenceController`
  - `OrganizationContextController` (org switcher)
  - `OrganizationNotificationController`
  - `SecurityChallengeController` (step-up code issuance)
  - `SecuritySessionController` (sign out other sessions)
  - `Admin\ReportController`
  - `Polar\WebhookController` (route exists, but no action is bound)
- **Unrouted methods:**
  - `JobApplicationController::index/documents/notifications`
  - `JobController::listings/browse/show`
  - `LocationController::countries`
  - `ProfileController::showApplicant`
  - `WorkableJobController::home/dashboard/index`
  - `Admin\PlatformSettingsController::edit/update/mail/permissions/templates/updateTemplate`. These redirect to the unregistered routes `admin.settings.edit` and `admin.settings.templates` (`PlatformSettingsController.php:41,82`).
- **Unreferenced views:**
  - `organisations/jobs/show-redesigned.blade.php`. It links to the non-existent route `organisations.applications.index` (line 78).
  - `client/job-application/partials/profile.blade.php`.
- **Dead route names** in `InitializeOrganizationContext.php:47`: `Browse-jobs`, `client.jobs-listings`, `job-details`.
- **Orphan code:** model `app/Models/slug.php` (lowercase class, `slugs` table); `StoreContactRequest` (no contact route).
- **Stale self-description:** `AdminReportService.php:479-484` says that employment type is "not tracked on job posts yet" and that the workflow is "pending, approved, rejected". Both are stale.
- **Planned but deleted e2e specs:** `e2e/legal-pages.spec.js`, `job-show-card.spec.js`, `email-templates.spec.js`, `csp-console-check.spec.js` and `application-form-submission.spec.js` were deleted in `805c7a9`.

### Inconsistent naming
- **Spelling and naming of employer areas:** `organisations.*` (British) for employer routes and views, but `Organization*` models and `/organizations/{slug}/careers`. Applicants are `client.*` / `client/` in routes and views. Legacy `employer_id` on `job_posts`, and leftover `employer.*` names noted in `docs/superpowers/specs/2026-10-28-hiring-team-wireup-design.md`.
- **Model vs table names:** `Job` ↔ `job_posts`, `JobPosting` ↔ `job_postings`, `ApplicationForm` vs `JobApplication`, `Company` (Workable account) vs `Organization` (tenant).
- **URL and view casing:** mixed-case URLs and views (`/About`, `/ContactUs`, `About.blade.php`), versus kebab-case `/how-it-works` and `/terms-of-service`.
- **Brand casing:** "MartHire" vs "Marthire".

### Fat controllers
- **Largest controllers:**
  - `Admin/UserManagementController.php` (639 lines: listing, filtering, CSV export, file streaming, path guards, MIME sniffing)
  - `JobController.php` (522)
  - `OrganizationOnboardingController.php` (415)
  - `WorkableJobController.php` (363)
  - `JobApplicationController.php` (299)
  - `OrganizationApplicationController.php` (293)
- **Services are also large:** `AdminReportService` (645), `OrganizationDemoRequestService` (597), `AdminDashboardService` (509), `ApplicationFormService` (488).

### N+1 and performance risks
- **Uncached permission checks.** `OrganizationPermissions::membership()` runs a query on **every** `can()` call, and `canAccessJob()` adds another (`OrganizationPermissions.php:28-37, 56-67`). Nothing is memoised. The jobs index evaluates `@can('update'|'close'|'delete', $job)` **per row** (`organisations/jobs/index.blade.php:94,99,110`). That is about 3 × 2 queries per row, or roughly 60 queries for a 10-row page.
- **Repeated membership queries per request.** The `components.layout` composer re-queries memberships and the notification summary on every layout render. `layouts.app` repeats the notification summary (`AppServiceProvider.php:94-124`).
- **Public board loads everything.** It pulls up to 180 rows (90 native + 90 Workable) on every `/jobs` request and filters in the browser (`PublicJobService.php:42-63`).
- **Phone country list.** `PhoneNumberService::countries()` rebuilds about 245 libphonenumber regions + World lookups + flag URLs on every request (it is request-scoped, with no cross-request cache) (`app/Services/PhoneNumberService.php:76-103`).
  - **Observed live:** the first `/request-demo` render exceeded PHP's 60-second limit (`Maximum execution time … organization-demo/create.blade.php`) while the test suite was running. A later load took about 8 seconds.
  - **Slow pages locally:** public pages took 4–12 seconds and employer pages 10–37 seconds on `php artisan serve`. These numbers are indicative only, because the machine was also running tests.
- **Sitewide view composer.** `View::composer('*')` attaches `platformBrand` to **every** view render, including components (`AppServiceProvider.php:58-60`). It is cached per request by a scoped service.

### Inline authorization (violates the owner's "use @can or policies" rule)

**Controllers:**

| Location | Inline check |
|---|---|
| `app/Http/Controllers/Admin/AccountDeletionController.php:15` | `abort_unless($request->user()?->isAdmin(), 403)` |
| `app/Http/Controllers/Admin/PlatformSettingsController.php:87` | `isAdmin() && isActive() && hasVerifiedEmail()` |
| `app/Http/Controllers/Admin/UserManagementController.php:529-530` | `isAdmin()`, `isApplicant()` |
| `app/Http/Controllers/ApplicantProfileController.php:81,90,119,147` | `isApplicant()` |
| `app/Http/Controllers/JobApplicationController.php:60` | `isApplicant()` |
| `app/Http/Controllers/JobController.php:415-429` | `isAdmin()` / `isApplicant()` branching (dead method) |
| `app/Http/Controllers/OrganizationOnboardingController.php:56-57, 138-139` | `$membership->role !== OrganizationRole::Owner` |
| `app/Http/Controllers/OrganizationTeamController.php:63` | `$actorMembership->role === OrganizationRole::Owner` |
| `app/Http/Controllers/ProfileController.php:50-55` | `isApplicant()`, `isOrganization()` |
| `app/Http/Controllers/SettingsController.php:32,44,47-48` | `isOrganization()`, `isApplicant()`, `isAdmin()` |
| `app/Http/Controllers/InterviewResponseController.php:56` | `isApplicant()` |
| `app/Http/Controllers/OrganizationDashboardController.php:41` | passes the raw `ROLE_PERMISSIONS` array to the view |
| `app/Policies/JobPolicy.php` | `viewModeration/suspend/deleteAsModerator` use `isAdmin()` (acceptable inside a policy) |
| Uncommitted `app/Http/Controllers/Polar/SubscriptionController.php:35,145,189,221` | hand-rolled membership check instead of a policy (and it calls a non-existent relation) |

**Blade:**

| Location | Inline check |
|---|---|
| `resources/views/organisations/dashboard.blade.php:114-115` | `in_array($key, $permissions, true)` |
| `resources/views/layouts/navigation.blade.php:5-27` | builds menus with `isAdmin()` / `isOrganization()` |
| `resources/views/layouts/app.blade.php:74-76` | `isAdmin()` / `isOrganization()` / `isApplicant()` |
| `resources/views/profile/edit.blade.php:2,5,8` | `isApplicant()` |
| `resources/views/profile/partials/update-profile-information-form.blade.php:16,49,84,100,115` | `isApplicant()` |
| `resources/views/admin/users/index.blade.php:160,168,184` | `isApplicant()`, `isOrganization()` |

- The organization "Team" nav link is shown to all roles, but `OrganizationPolicy::manageTeam` returns 403 for recruiters, hiring managers and interviewers (`navigation.blade.php:32`).

### Missing tests
- **Not tested at all:**
  - Polar billing
  - organization settings / careers branding update (`OrganizationSettingsController`)
  - the `JobTeamController` per-job assignment (apart from indirect coverage)
  - the Reverb `organizations.*` channel for non-admin cases
  - `ProcessApplicantInactivity`
  - account closure for Google users
  - notification outbox draining
  - `PublicMediaController` caching
- **e2e:** only `e2e/pricing.spec.ts` (11 checks on static pricing) and a placeholder `e2e/home.spec.js` (`expect(true).toBe(true)`).
- **Playwright CI** (`.github/workflows/playwright.yml`) never starts the Laravel app. Tests target `http://127.0.0.1:8000` (`playwright.config.js:27`), so CI e2e cannot pass as written.

### Security and data-protection concerns
1. **Default tenant isolation is off for non-organization users.** Applicants, admins and guests run with the global scope disabled (`InitializeOrganizationContext.php:27-31`). Any new query written for those users must add explicit constraints. Combined with the unscoped route bindings (`web.php:52-82`), this is a sharp edge for future features.
2. **Candidate photos are public.** Application snapshot photos are copied to `profile-images/application-{uuid}` (`ApplicationFormService.php:376`), and `profile-images` is served **without authentication** by `/media/{path}` (`config/public-media.php:16`, `PublicMediaController`). The UUID names reduce, but do not remove, exposure of candidate PII.
3. **Sensitive demographics are visible to every reviewer.** Gender, marital status, date of birth and state/LGA are stored in **plaintext** on `application_forms` and shown to every employer reviewer (`resources/views/organisations/candidates/show.blade.php:115`, `CandidateReviewService.php:49-84`). By contrast, profile self-identification is encrypted and kept separate (`CandidateSelfIdentification`). This is a discrimination and data-minimisation risk, and the opposite of the separation recommended in `docs/reviews/applicant-ats-benchmark.md`.
4. **ID document numbers are plaintext.** National ID and passport `document_number` values are stored without encryption (`application_documents.document_number`, no cast in `ApplicationDocument`).
5. **No recorded consent on native applications.** There is only a notice (`client/job-application/partials/review.blade.php:11-14`). The Workable path records consent (`job_applications.consent_version`, `consented_at`).
6. **Retention is defined for accounts, not for applications.**
   - Applicant **accounts** are auto-deleted after 30 days of inactivity (`ProcessApplicantInactivity.php:20-26`). This is aggressive, and it is unclear whether it is disclosed at sign-up.
   - Application records are "retained" with no per-organization retention or anonymisation policy (`ProfileController.php:150`, migration `2026_11_16_090000_create_account_deletion_lifecycles_and_preserve_applications.php`).
   - Failed Workable payloads are purged (`job-applications:purge-failed`).
7. **Google-only users cannot self-delete.** The step-up code endpoint is unrouted (section 4.12).
8. **Hard-coded fallback admin credentials.** `database/seeders/AdminSeeder.php:18-21` falls back to a hard-coded personal email and a weak default password when the `ADMIN_*` env vars are absent. Values are not repeated here.
9. **Uncommitted Polar code issues:** full webhook payloads are logged (customer PII) (`ProcessPolarWebhook.php:29-32`); there is no policy on billing endpoints; and any member, including Interviewers, could start checkout or assign seats once fixed (section 10).
10. **Positive controls observed:**
    - Private document disk with authorized and logged streaming and MIME sniffing.
    - CSV formula-injection sanitising.
    - Session encryption (`.env.example`: `SESSION_ENCRYPT=true`).
    - `trustHosts`, `SecurityHeaders` middleware.
    - Hashed one-time tokens for invitations, demo setup and security challenges.
    - Encrypted Workable tokens and payloads.
    - Rate limiting with fail-open control (`app/Support/RateLimiting/*`).
    - Security audit notes in `docs/security-audit-2026-11.md`.

---

## 7. Tests

### What exists
- **PHP (Pest 3):** 77 files and 436 `test()`/`it()` declarations.
  - **Feature tests:** `tests/Feature/` covers Admin, ApplicantProfile, Auth, DesignSystem, Jobs, Locations, Notifications, Organizations (13 files: candidates, interviews, documents, selection, jobs, onboarding, team, email templates, live tables), Phone, Realtime, Settings, Workable (8 files), plus root tests for the demo-request workflow, dashboards, branding, legal pages, public media and profile.
  - **Unit tests:** `tests/Unit/` covers rate limiting, security headers, session cookie and trusted hosts, Workable DTOs, client and models, the CSV sanitiser, phone service, upload limits and the broadcaster.
  - **Fixtures:** `tests/Fixtures/{applications,workable}`.
- **JavaScript (`node --test`):** 12 files in `tests/js/*.test.mjs` cover the wizard, live tables, realtime, PDF session, phone and location selectors, and notification sound.
- **e2e (Playwright):** `e2e/pricing.spec.ts` (11 checks on the static pricing page) and `e2e/home.spec.js` (a placeholder, `expect(true).toBe(true)`). There are no e2e tests for any authenticated flow.
- **CI:**
  - `.github/workflows/laravel.yml` runs `php artisan test` on PHP 8.5.
  - `.github/workflows/playwright.yml` runs `npx playwright test` without starting the app, so CI e2e cannot reach `127.0.0.1:8000`.

### `php artisan test` result (run 2026-12-14, SQLite in-memory)
- **The full command fails before running any test (exit 255).** Pest reports: "Test case `Tests\TestCase` can not be used. The folder `tests\Unit\Workable\CompanyModelTest.php` already uses the test case `Tests\TestCase`."
  - **Cause:** commit `33b5c57` added `pest()->extend(TestCase::class)->in('Unit')` (`tests/Pest.php:21-22`), while 4 unit files still call `uses(TestCase::class, …)`: `tests/Unit/Workable/{CompanyModelTest,JobPostingModelTest,WorkableClientTest}.php` and `tests/Unit/WorkspaceUpdateBroadcasterTest.php`.
  - **Effect:** CI on `laravel.yml` therefore cannot be green.
- **Feature suite run on its own** (`php artisan test --testsuite=Feature`): **390 passed, 27 failed (2,908 assertions), 2,562 seconds.**
  - Failing files: `Admin/LiveUserTablesTest` (1), `Admin/UserManagementTest` (1), `ApplicantProfile/ApplicantProfileSectionsTest` (2), `HowItWorksPageTest` (1), `LiveDashboardTablesTest` (3), `OrganizationDemoRequestWorkflowTest` (2), `Organizations/CandidateDocumentWorkspaceTest` (3), `Organizations/CandidateManagementTest` (4), `Organizations/CandidateSelectionWorkflowTest` (1), `Organizations/LiveOrganizationTablesTest` (1), `Organizations/OrganizationOnboardingTest` (1), `Organizations/TeamManagementTest` (2), `ProfileTest` (1), `Realtime/AdminApplicantAccountUpdatesTest` (1), `Realtime/AdminOrganizationModerationNotificationsTest` (2), `Workable/ApplySubmissionTest` (1, rate limit: expected 429, got 201).
  - Dominant symptoms: 10 failures are unexpected 302 redirects (expected 200 or 403), mostly employer and candidate routes. This is consistent with the onboarding and organization middleware redirecting test users. Four are HTML-fragment mismatches. Two image previews returned 415 instead of 200.
- **Non-conflicting unit tests** (everything except the 4 conflicting files): **40 passed, 1 failed.** The failure is `Security/SessionCookieConfigurationTest` ("defaults production session cookies to secure…").
- **Not run:** JS tests and e2e (the e2e run was excluded by instruction).
- **Overall verdict:** the suite is red. Roughly 6% of feature tests fail, and the entry-point command cannot start.

---

## 8. Recent history (`git log --oneline -60`)

- **Window:** the last 60 commits run from 2026-11-20 to 2026-12-12; there are 231 commits in total.
- **Commit-message quality is low.** About 30 of the 60 are named "applications minit update" or "update applications logic on apply form".
- **Hot spots by area:**
  - **Pricing page redesign (8 commits, 2026-12-11/12):** `2beef6f`…`8329900`, in `resources/css/nw-pricing.css` (6 touches) and `resources/views/Pricing.blade.php`. It follows the plan in `docs/superpowers/plans/2026-12-11-pricing-page-redesign.md`, adds `e2e/pricing.spec.ts`, and finishes with "wired pricing blade".
  - **Application form and apply flow (about 30 commits):** `StoreApplicationFormRequest`, `client/job-application*.blade.php` partials, `NativeApplicationTest.php` (3), `ApplySubmissionTest.php`, `SubmitJobApplicationJob`, `JobScreeningQuestionType`, `JobDescription`, `config/workable.php`, `TestDataSeeder.php` (`8bafb05`).
  - **Organization onboarding v2 (`0a2bab6`, `0cb688b`):** `OrganizationOnboardingController.php` (4 touches), `organisations/onboarding/v2/*` partials. These partials were later replaced by a single `v2.blade.php`.
  - **Public page imagery and "sloppy UI" fixes (`bce7924`, `9334ccf`, `42b12a7`):** `public/images/*` (16 files), `components/site-header.blade.php`.
  - **Email templates and screenshots:** `resources/views/emails/*`, `vendor/mail/*`. About 60 e2e screenshots were added and then deleted (`805c7a9`).
  - **CI and tooling:** Laravel test workflow (`10b89dd`, `2538d2e`), Playwright workflow and smoke test (`c6bf559`, `a1e4909`), CodeQL added (`de3b9ff`) and later removed. `33b5c57` "Align tests with current Laravel implementation" **introduced the Pest bootstrap conflict** that now stops `php artisan test` from starting (section 7).
  - **Agent tooling churn:** skill bundles under `.codeartsdoer/skills/*` and `.agents/skills/*`.
  - **Routes:** `routes/web.php` (4 touches) and `routes/console.php` (2).

---

## 9. Live app (local) and screenshots

### Setup
- **The server was not running.** The brief said the app was up at `http://127.0.0.1:8000`, but nothing was listening there; port 80 served the XAMPP default page.
- **What I did instead:** I started `php artisan serve --host=127.0.0.1 --port=8000` (the configured `APP_URL`), crawled with Playwright and installed Chrome (`channel: 'chrome'`, script in the scratchpad), and then stopped the server.
- **Data changes:** none beyond what signing in does (session, `last_login_at`). I deliberately did not log out, because logout bumps `authentication_version`.

### Public pages
- **Status:** every page in section 5 returned 200, except `/for-job-seekers` (404; it is only an anchor on the home page).
- **Response times:** 4–12 seconds per page on the dev server. The first `/request-demo` load hit PHP's 60-second limit (see section 6, *N+1 and performance risks*).

### Employer workspace
Signed in as the **TestDataSeeder organization account** (owner, onboarding complete); it landed on `/organisations/dashboard`.

- **Sidebar:**
  - **Overview:** Dashboard
  - **Recruitment:** Jobs, Candidates, Team, Email templates
  - **Account:** Profile, Notifications, Settings, Help & support (links to `/ContactUs`)
- **Top bar:** "Search jobs" box, "Find jobs" link, dark-mode toggle, notification bell, user menu.

| Page | What it shows (recorded live) |
|---|---|
| Dashboard (`/organisations/dashboard`) | Greeting; KPI cards Open jobs, Applicants, Applications, "Hired candidates" (the Selected stage); Recent applications; Most applied-for jobs; "Your permissions" checklist |
| Jobs (`/organisations/jobs`) | "Your jobs" table with Filter and New job; per-row Close job and Delete job permanently |
| Post a job (`/organisations/jobs/create`) | Quill description, screening questions ("Add screening question"), Save as draft, Publish |
| Job detail (`/organisations/jobs/{slug}`) | Job description + "Hiring team" assignment (Save hiring team) |
| Candidates (`/organisations/candidates`) | "Candidate Pipeline" table with Filter and Export (empty for this organization) |
| Team (`/organisations/team`) | Invite a teammate, Invitations, Members (View, Edit) |
| Email templates (`/organisations/email-templates`) | "Candidate email studio": 4 interview messages (online and onsite invitation, rescheduled, cancelled) |
| Settings (`/settings`) | Appearance & regional settings, in-app notification sound, Email notifications, Organization profile and hiring defaults |
| Notifications, Profile | Inbox; Personal details, Change password (via reset link), Delete account |

The seeded organization had no applications, so I could not capture the candidate review workspace.

### Job seeker workspace
- **Not observed live.** The seeded applicant account (`DatabaseSeeder`, factory default password) rejected the factory-default password, so it appears to have been changed locally. I did not guess other credentials. The two screenshots that captured the login page instead were deleted.
- **Navigation from code** (`resources/views/layouts/navigation.blade.php:45-61`):
  - **Overview:** Dashboard, My applications (`#applications`), New roles (`#recommended`)
  - **Find work:** Browse jobs (`/workable-jobs`), Job categories (`/#categories`)
  - **Account:** Profile, Notifications, Settings, Help & support
- **Dashboard content** (`client/dashboard.blade.php`): greeting, "Your applications" table, profile checklist, suggested jobs, and the job preference and alert form.

### Screenshots
All are in `docs/research_notes/Recruitment platform competitive review/screens/`:

- **Public:** `marthire-home.png`, `marthire-jobs.png`, `marthire-job-detail.png`, `marthire-pricing.png`, `marthire-how-it-works.png`, `marthire-request-demo.png`
- **Employer:** `marthire-employer-dashboard.png`, `marthire-employer-jobs.png`, `marthire-employer-job-create.png`, `marthire-employer-job-detail.png`, `marthire-employer-candidates.png`

---

## 10. In-progress Polar.sh billing (uncommitted working tree)

**Files:**
- New: `app/Http/Controllers/Polar/{SubscriptionController,WebhookController}.php`, `app/Services/Polar/{PolarService,PolarSignatureValidator}.php`, `app/Jobs/ProcessPolarWebhook.php`, `app/Models/OrganizationSeat.php`, `database/factories/OrganizationSeatFactory.php`, `config/webhook-client.php`, `database/migrations/2026_12_14_090413_add_polar_fields_to_organizations_and_users.php`.
- Modified: `routes/web.php` (+15), `bootstrap/app.php` (CSRF exception for `webhooks/polar`), `config/services.php` (`polar` block), `.env.example` (`POLAR_*`), `app/Models/{Organization,User}.php` (fillable, casts, `seats()`), `composer.json` / `composer.lock`.
- The migration **has already been applied to the local database**: `model:show` lists the `polar_*` columns and `organization_seats`.

**Intended design:**
- Organization (seat-based) and personal (user) subscriptions through Polar checkout sessions.
- Webhooks stored through spatie/webhook-client and processed on the `webhooks` queue.
- Seats tracked by email in `organization_seats`.
- The JSON endpoints are `billing.*` (`web.php:147-155`).

**Defects (the feature cannot work as written):**

| # | Defect | Evidence |
|---|---|---|
| 1 | The webhook route has **no action**: the array holds only a class, and `route:list` shows `POST webhooks/polar` with no controller. The middleware alias `'webhook: polar'` is not registered (it even contains a space). Spatie's `Route::webhooks()` macro is not used. | `web.php:143-145` |
| 2 | `WebhookController::__invoke` calls `$this->storeWebhookCall()`, which does not exist on Spatie's base controller (its `__invoke` takes a `WebhookConfig` and delegates to `WebhookProcessor`). The base class already dispatches `process_webhook_job`, so the job would also run twice. | `app/Http/Controllers/Polar/WebhookController.php:17-20`; `vendor/spatie/laravel-webhook-client/src/Http/Controllers/WebhookController.php` |
| 3 | No `webhook_calls` migration is published, so the table is missing. | `ls database/migrations` |
| 4 | `SubscriptionController` calls `$organization->users()`, but `Organization` has no `users()` relation (only `members()`). Every organization endpoint would throw. | `SubscriptionController.php:35,145,189,221`; `app/Models/Organization.php:65-88` |
| 5 | Inline authorization violates the owner's rule. Any member, any role, passes. There is no `OrganizationPolicy` method for billing. | same lines |
| 6 | `$organization->email` is used, but there is no such column. | `SubscriptionController.php:43` |
| 7 | Default success and cancel URLs point to `/organization/{id}/billing` and `/billing`, which do not exist (employer routes are `/organisations/...`). There is no billing view. | `SubscriptionController.php:56-57,112-113` |
| 8 | `{organization}` binds by **slug** (`Organization::getRouteKeyName()`), while metadata and webhooks use numeric IDs. | `Organization.php:50-53` |
| 9 | Seats are keyed by email, are not linked to `OrganizationMember` or `TeamInvitation`, are not tenant-scoped (`OrganizationSeat` lacks `BelongsToOrganization`), and are never enforced. `assignSeat` and `revokeSeat` have Polar API calls left as TODOs. | `OrganizationSeat.php`; `SubscriptionController.php:193-205,227` |
| 10 | Seat detection relies on benefit IDs starting with `seat_`, which is an assumption about Polar IDs. The legacy HMAC fallback accepts a bare hex signature. | `ProcessPolarWebhook.php:181,202,216`; `PolarSignatureValidator.php:37-42` |
| 11 | Webhook logging writes full payloads (PII) to the log. | `ProcessPolarWebhook.php:29-32,152` |
| 12 | There are no tests and no plan-limit enforcement (section 5). The FAQ still says payments go through Stripe. | — |

---

## 11. Feature coverage summary

| Area | Status | Evidence file paths | Notes |
|---|---|---|---|
| Org sign-up (demo request → approval → setup) | Complete | `routes/web.php:87-97,189-200`; `app/Services/OrganizationDemoRequestService.php`; `tests/Feature/OrganizationDemoRequestWorkflowTest.php` | Sales-led only |
| Org onboarding | Complete (duplicated v1/v2) | `app/Http/Controllers/OrganizationOnboardingController.php`; `resources/views/organisations/onboarding/*` | |
| Team management and invitations | Complete | `app/Http/Controllers/OrganizationTeamController.php`; `TeamInvitationController.php`; `app/Services/OrganizationTeamService.php` | Org switcher unrouted |
| Roles and permissions | Partial | `app/Support/OrganizationPermissions.php:18-24`; `app/Policies/*` | 5 fixed roles, no custom roles |
| Job CRUD, draft and publish, screening questions | Complete | `app/Http/Controllers/JobController.php:99-391`; `resources/views/organisations/jobs/_form.blade.php`; `resources/js/job-form.js` | No requisitions, approvals, templates or salary |
| Job distribution, careers page | Partial | `app/Http/Controllers/PublicOrganizationCareerController.php`; `app/Services/PublicJobService.php` | No external job boards or feeds |
| Applicant management | Complete (basic) | `app/Http/Controllers/OrganizationApplicationController.php`; `app/Services/CandidateReviewService.php` | No bulk, kanban, tags or ratings |
| Pipeline stages | Partial (fixed, global) | `app/Enums/CandidatePipelineStage.php:16-25`; `app/Services/PipelineTransitionService.php` | Not configurable per job or org |
| Candidate search and sourcing | Stub | `OrganizationApplicationController.php:206-231` | No talent pool |
| Résumé and profile | Partial | `ApplicationDocumentPreviewController.php`; `resources/js/candidate-review.js`; `ApplicantProfileService.php` | No parsing; per-application snapshot only |
| Interview scheduling | Partial | `app/Http/Controllers/OrganizationInterviewController.php`; `app/Services/InterviewService.php`; `InterviewResponseController.php` | No calendar, no interviewer assignment |
| Scorecards, feedback, offers | Missing | Permissions only: `OrganizationPermissions.php:19-23`; `ApplicationFormPolicy.php` | |
| Notes, tasks, mentions | Stub | `ApplicationFormPolicy::addNote/createTask` | No models |
| Employer analytics | Partial | `app/Services/OrganizationDashboardService.php` | Counts and time series only |
| Candidate communication | Partial | `app/Services/CandidateMessageService.php`; `OrganizationEmailTemplateController.php` | Interview emails only |
| Automation and AI | Missing | — (client-side regex résumé autofill only: `resources/js/candidate-resume-autofill.js`) | Pricing advertises MCP |
| Billing, plans and seats | Stub (WIP, broken) | `app/Http/Controllers/Polar/*`; `app/Jobs/ProcessPolarWebhook.php` | Section 10 |
| Integrations | Partial | `app/Integrations/Workable/*`; `README.md` | Workable only, with live credentials pending; Greenhouse spec only |
| Admin back office | Partial | `app/Http/Controllers/Admin/*`; `resources/views/admin/*` | Platform settings and reports unrouted |
| Seeker registration and verification | Complete | `routes/auth.php`; `app/Services/EmailVerificationService.php` | No 2FA |
| Seeker profile | Complete | `app/Http/Controllers/ApplicantProfileController.php`; `app/Services/ApplicantProfileService.php` | |
| Seeker CV management | Complete (single CV) | `routes/web.php:344-346` | |
| Job discovery | Partial | `app/Services/PublicJobService.php:42-63`; `resources/views/Jobs.blade.php` | Capped at 90+90, client-side filtering |
| Applying | Complete | `app/Http/Controllers/JobApplicationController.php`; `app/Services/ApplicationFormService.php`; `WorkableJobController.php` | No consent record (native) |
| Application tracking | Partial | `app/Http/Controllers/ClientDashboardController.php`; `resources/views/client/application-show.blade.php` | Interviews not shown |
| Saved jobs | Missing | — | |
| Job alerts | Stub | `app/Models/CandidateJobPreference.php`; `app/Enums/JobAlertFrequency.php` | Preference only, nothing sends |
| Seeker interview responses | Partial | `app/Http/Controllers/InterviewResponseController.php` | Signed links |
| Seeker status notifications | Complete | `app/Services/WorkflowNotificationService.php:78` | |
| Messaging | Missing | — | |
| Account deletion and data rights | Partial | `ProfileController.php:142-151`; `app/Console/Commands/ProcessApplicantInactivity.php` | Google users blocked; no export |

---

## 12. Architectural weaknesses (with evidence)

1. **Hard-coded hiring model.** There is one global linear pipeline (`CandidatePipelineStage.php:16-25`) and a fixed role matrix (`OrganizationPermissions.php:18-24`). Configurable stages, per-job workflows, custom roles, scorecards and offers all require new schema. Today every hiring rule lives in PHP enums and constants.
2. **Permissions without features.** Notes, evaluations, tasks and assignment are permissioned and policy-checked, but there are no entities behind them (`ApplicationFormPolicy.php`). The product looks more complete in the permission UI (`organisations/dashboard.blade.php:114-115`) than it is.
3. **Fragmented job and application domain.** There are two job tables, two application tables and two apply controllers (section 6, item 1), unified only at presentation level (`PublicJobService`). Analytics, notifications and seeker tracking cover only the native side.
4. **Tenant safety depends on discipline.**
   - The global scope is disabled for every non-organization user (`InitializeOrganizationContext.php:27-31`).
   - Route bindings are unscoped (`web.php:52-82`).
   - Several organization-owned models lack the trait (`EmailTemplate`, `OrganizationSetting`, `WorkflowNotification`, `OrganizationSeat`).
5. **Authorization is split across middleware, policies and inline checks.** The rule set is the `role:` middleware, policies, gates, `OrganizationPermissions::can()` and many inline `isX()` checks in controllers and Blade (section 6). Permission lookups are not memoised, which creates N+1 patterns in tables.
6. **Billing and plan enforcement are absent.** The pricing page promises limits and features (SMS, ads, MCP, webhooks, digests, Stripe) that do not exist. The Polar work is uncommitted and non-functional (section 10). There is no `plan` or `subscription` concept tied to `OrganizationPermissions`.
7. **No self-serve employer acquisition.** The pricing CTAs lead to applicant registration (`RegisteredUserController.php:57`), and employers can only join through an admin-approved demo request. This blocks product-led growth funnels like Workable's free trial.
8. **Scalability of discovery.**
   - The public board is capped at 180 rows and filtered in the browser (`PublicJobService.php:42-63`).
   - There is no search index.
   - Expired jobs are never closed (`jobs:close-expired` is unscheduled).
   - The per-request phone metadata build is expensive (`PhoneNumberService.php:76-103`).
9. **Dead code and parallel experiments** (section 6) and low-signal commit messages (section 8). Together they raise onboarding cost and the risk of regressions. The test suite currently does not start (section 7).
10. **Data protection gaps for candidate PII.**
    - Public application photos.
    - Plaintext demographics and ID numbers shown to all reviewers.
    - No recorded consent on native applications.
    - No application-level retention or anonymisation.
    - Aggressive 30-day account auto-deletion.
    - Google users blocked from self-deletion (section 6, *Security*).
