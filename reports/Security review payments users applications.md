# Security review: Polar payments, users and applications

Date: 16 December 2026 · Commit `8329900` with uncommitted changes (billing, plan changes, notifications) · Method: Cloudflare `security-audit` skill, guidance mode (focused review)

## Summary

| # | Finding | Severity | Status |
|---|---|---|---|
| 1 | Session opened before Google sign-in verifies the email survives it: account pre-hijack | **Medium** | **Fixed** |
| 2 | `POST /confirm-password` allows unlimited password guesses | Low | **Fixed** |
| 3 | Free-plan applicant cap can be exceeded by simultaneous submissions | Low | **Fixed** |
| N1 | Production `APP_DEBUG` / `APP_ENV` | — | Needs validation (deployment) |
| N2 | Shared-hosting web root exposes `.env` or logs | — | Needs validation (deployment) |

The payment path (Polar webhook, checkout, plan changes, billing pages) produced **no finding**. Access control around candidates, documents and profile photos is consistent and object-scoped.

## Fixes applied (16 December 2026)

| # | Change | Regression test |
|---|---|---|
| 1 | `GoogleAuthController`: when Google verifies an account that was never verified, `AccountLifecycleService::revoke()` runs after the password rotation, in both branches. It bumps `authentication_version`, rotates `remember_token` and deletes stored sessions. The new Google session is stamped afterwards, so the owner stays signed in. | `tests/Feature/Auth/GoogleAccountLinkingTest.php`: the early session is sent to login; the owner stays signed in; a verified account's other sessions are untouched |
| 2 | `POST confirm-password` uses a new `password-confirm` limiter (`AbuseGuard`, thresholds in `config/rate_limiting.php`): 5 a minute and 20 an hour per user, checked before the password. | `tests/Feature/Auth/PasswordConfirmationTest.php`: the sixth attempt is refused even with the right password (429 for JSON) |
| 3 | `ApplicationFormService::submit()` locks the job row with `lockForUpdate()` instead of `sharedLock()`, so submissions to one job pass the monthly cap one at a time. | None for the race itself: the test database (SQLite) ignores row locks. Existing applicant-cap tests still pass. |

## Scope and method

The skill's guidance mode was used because the request names three areas, not a whole-codebase audit. That means the skill's method and finding rules (each finding needs a lower-trust actor, a crossed boundary and a concrete result), its attack-class lists (injection, access control, business logic, payment event binding, plan and entitlement, absent and uneven controls, files), and the project's `laravel-security` checklist for Laravel specifics. No skill scripts were run and no sub-agents were started.

What was read: all 180 routes with their middleware, the Polar webhook validator, sync, client, plan-change and billing controller, plan limits, authentication (login, registration, Google sign-in, password reset and confirmation, session versioning), organization context and team roles, application submission, document and photo access, uploads, job description HTML.

Findings 1 and 2 were reproduced with temporary Pest tests on the local test database (removed afterwards). No deployed system was contacted.

Not covered: a dependency advisory check (sends package names to OSV; ask if you want it), admin user-management actions beyond their middleware, interviews and candidate email, real-time broadcasting channels, and a second independent pass. One review never finds everything.

---

## 1. Session opened before Google sign-in verifies the email survives it (Medium)

**Attacker:** anyone who knows a person's email before that person creates a Marthire account.

**Path:**

1. The attacker registers at `POST /register` with the victim's email and a password. Registration signs them in (`RegisteredUserController.php:68`); the account is pending and unverified, and the attacker keeps that session open.
2. Later the real owner clicks **Continue with Google**. Google confirms the email, so `GoogleAuthController.php:82-85` (and `:96-98` in the locked branch) links the Google ID, replaces the password with a random one, and `EmailVerificationService::verifyTrustedEmail()` activates and verifies the account.
3. Nothing ends existing sessions: `authentication_version` and `remember_token` are unchanged, so `EnsureAuthenticationVersion` still accepts the attacker's session.
4. The attacker's session now belongs to a verified, active account owned by the victim. They see everything the victim later adds: applications, CV, identity documents, profile.

**Evidence:** reproduction test (removed): after the Google callback, `authentication_version` and `remember_token` were unchanged, and the session opened at registration loaded `/client/dashboard` (a verified-only page) with status 200.

**Why Medium, not High:** the attacker must register first, guess that the victim will use Google, and keep the session alive (the idle timeout applies) until then. The result, though, is full access to the account.

**Fix:** where the code already rotates the pre-registration password, also end every other session with the existing service:

```php
// GoogleAuthController, both branches where ! email_verified_at
$update['password'] = Hash::make(Str::random(40));
$user->update($update);
$accounts->revoke($user); // bumps authentication_version, rotates remember_token
```

`AccountLifecycleService::revoke()` already exists and is what password reset uses. Add a regression test that the pre-registration session gets "Your session has ended" after the Google callback.

## 2. `POST /confirm-password` allows unlimited password guesses (Low)

**Attacker:** someone who already holds a signed-in session of the victim (stolen cookie, shared computer).

**Path:** `routes/auth.php:68` has no `throttle`, and `ConfirmablePasswordController::store()` checks the password with `Auth::validate()` without a rate limiter. Each wrong guess is answered immediately.

**Evidence:** reproduction test (removed): 40 wrong guesses in a row from one session, none rate limited; the correct password was then accepted.

**Result:** the session holder can recover the account password by guessing, and then sign in elsewhere or reuse it on other sites. No Marthire route currently requires `password.confirm`, so the endpoint protects nothing; it only leaks.

**Fix:** remove the two `confirm-password` routes if nothing uses them, or add `->middleware('throttle:6,1')` (or the same limiter as login) to the POST.

## 3. Free-plan applicant cap can be exceeded by simultaneous submissions (Low)

**Path:** `ApplicationFormService.php:53` reads the job with `sharedLock()` and then `PlanLimits::acceptsMoreApplications()` counts this month's applications (`PlanLimits.php:86-95`). Shared locks do not block each other, so two submissions at the same moment both see 24 of 25 and both insert.

**Result:** a Free organization receives a few more than 25 applications on a busy job. There is no data exposure; it only weakens the paid-plan limit. Invitations and open jobs are not affected: they lock the organization row.

**Fix:** use `lockForUpdate()` on the job row at line 53, so submissions to one job are checked one at a time.

---

## Needs validation on production

These depend on server settings that the repository does not show. Check them yourself; nothing here was probed.

**N1. `APP_DEBUG` and `APP_ENV`.** `.env.example` ships `APP_ENV=local` and `APP_DEBUG=true`. If production keeps either, Laravel shows stack traces with configuration to visitors, and Laravel Boost (installed as a dev dependency, but present if `vendor/` was uploaded from your machine) registers its `_boost/browser-logs` route, because Boost runs whenever the environment is local or debug is on. Check that the production `.env` has `APP_ENV=production` and `APP_DEBUG=false`, then clear the config cache.

**N2. Web root on shared hosting.** The app lives in `public_html/laravel13`, and the repository has no root `.htaccess`. If the domain's document root is `public_html` or `public_html/laravel13` (rather than `laravel13/public`), these may be downloadable: `.env` (database password, `APP_KEY`, `POLAR_ACCESS_TOKEN`, `POLAR_WEBHOOK_SECRET`), `storage/logs/laravel.log`. Check in a private browser window that each of these returns 404 or 403:

- `https://marthire.sovereignrefinery.com/.env`
- `https://marthire.sovereignrefinery.com/laravel13/.env`
- `https://marthire.sovereignrefinery.com/storage/logs/laravel.log`

If any one downloads, point the document root at `laravel13/public` in the hosting panel, then rotate every secret in `.env`.

---

## Checked and found safe

| Area | What holds |
|---|---|
| Polar webhook | Standard Webhooks signature, current and legacy secret, with the library's timestamp window against replays. Invalid signatures are rejected before anything is stored. |
| Linking a subscription to an organization | Uses `customer.external_id` or `metadata.organization_id`. Polar's public checkout links accept only `reference_id` and UTM tags, so only checkouts created by the server (with the secret token) can set these. Stale events (older `modified_at`) and ended old subscriptions are ignored. |
| Checkout, plan change, portal | Every action calls `Gate::authorize('manageBilling', $org)`; the organization comes from the server-side context; success and return URLs are built on the server; plan changes are throttled and never retried after a payment answer. |
| Plan limits | Invitations and opening jobs lock the organization row before counting. |
| Organization context | Chosen only from the user's own active memberships; the session value only picks among them. |
| Team roles | Managers are checked against the target member's own organization; HR managers cannot create, change or remove an Owner; the last owner is protected. |
| Candidates, documents, photos | Policies check ownership or `view_candidates` / `view_documents` on that specific application; the candidate list and export are scoped by `OrganizationPermissions::scopeApplications`, which also returns nothing for suspended users. |
| Uploads | Type and size limited; previews render inline only after the stored bytes match the expected signature; `nosniff` and `frame-ancestors 'self'`. |
| Private storage route `PUT/GET storage/{path}` | Requires a valid signed URL (Laravel `ReceiveFile` / `ServeFile`). |
| Job descriptions | Symfony HTML sanitizer with an element allowlist and `http`, `https`, `mailto` links only; other unescaped Blade output is the mail layout. |
| Mass assignment | `role` and `status` are fillable on `User`, but no user-facing request accepts them (the applicant details form prohibits `role`). |
| Google sign-in | Requires Google's `email_verified`; refuses a different Google ID for the same email. |
| Login and reset | Login rate-limited per email and IP; registration, reset and verification throttled; password reset ends other sessions. |
| Workable webhook | HMAC-SHA256 compared with `hash_equals`; all handlers are empty stubs. |

## Hardening (not vulnerabilities)

- `PolarSubscriptionSync` could also require that an incoming subscription's `customer_id` equals the organization's stored `polar_customer_id` once one is set. This holds today because of how Polar works; the check would make it hold in the code too.
- Add `active.account` to `organisations/candidates/export` for consistency with the document routes (data is already empty for suspended users).
- `WorkableWebhookController` logs the rejected signature value; log only that it failed.
