# Polar billing

Marthire charges **organizations** for a plan through [Polar](https://polar.sh). Job seekers never pay. This guide covers how billing works, how to set it up in sandbox and production, how to test it, and how to run it day to day.

- [1. How it works](#1-how-it-works)
- [2. Plans and limits](#2-plans-and-limits)
- [3. Set up Polar (sandbox first)](#3-set-up-polar-sandbox-first)
- [4. Configure Marthire](#4-configure-marthire)
- [5. Test the full flow](#5-test-the-full-flow)
- [6. Go live](#6-go-live)
- [7. Operations and troubleshooting](#7-operations-and-troubleshooting)
- [8. Code reference](#8-code-reference)
- [9. Changing plans, limits or prices](#9-changing-plans-limits-or-prices)
- [10. Subscribers changing plans](#10-subscribers-changing-plans)
- [11. Billing notifications](#11-billing-notifications)

---

## 1. How it works

**Polar owns all the money parts:** checkout, cards, invoices, tax, renewals, failed-payment retries and cancellation. Marthire does three things:

1. **Starts a checkout.** An organization owner clicks *Upgrade* on the Billing page. Marthire asks Polar for a hosted checkout link and sends the owner there.
2. **Opens the customer portal.** *Manage subscription* asks Polar for a short-lived portal link, where the owner changes plan, updates the card, downloads invoices or cancels.
3. **Listens to webhooks.** Polar tells Marthire about every subscription change. **The organization's plan changes only when a signed webhook arrives**, never from the browser returning after checkout.

```
Owner ── Upgrade ──▶ Marthire ── POST /v1/checkouts/ ──▶ Polar
  ▲                                                        │
  └──────────── redirected to Polar's checkout ◀───────────┘
                         │ pays
                         ▼
Polar ── subscription.* webhook (signed) ──▶ /webhooks/polar
                                               │ verify signature, store in webhook_calls
                                               ▼
                                     queue: ProcessPolarWebhook
                                               │
                                               ▼
                         PolarSubscriptionSync sets organizations.plan
```

### Key decisions

| Decision | Choice |
| --- | --- |
| Who pays | Organizations only. One Polar customer per organization. |
| Seats | Fixed limits per plan, enforced in Marthire. Polar does **not** bill per seat. |
| Sign-up | Organizations join through **Request a demo** and start on **Free**. They upgrade from **Billing** inside the app. |
| Downgrades | Limits block **new** actions only. Existing members, jobs and applications are never removed or hidden. |
| Plan changes | An existing subscription is changed in place with Polar's Update Subscription API, never a second checkout. Upgrades apply now and are charged now; downgrades apply at renewal. See section 10. |
| Who can manage billing | Owners only, through the `manage_billing` permission and `OrganizationPolicy::manageBilling`. |

### How a Marthire organization is linked to Polar

- Checkout sends `external_customer_id` = the Marthire **organization ID**. Polar creates or reuses a customer with that external ID, so each organization maps to exactly one Polar customer.
- Checkout also sends `metadata.organization_id` and `metadata.started_by` (the user ID). Polar copies checkout metadata onto the subscription.
- When a webhook arrives, the organization is found from `data.customer.external_id`, falling back to `data.metadata.organization_id`.
- After the first subscription webhook, Marthire stores Polar's customer ID in `organizations.polar_customer_id`. The customer portal needs it.

---

## 2. Plans and limits

Plans are defined in [`config/billing.php`](../../config/billing.php). A `null` limit means unlimited.

| Plan | Team members | Open jobs | Applicants per job per month | Price (set in Polar) |
| --- | --- | --- | --- | --- |
| Free | 1 (owner only) | 2 | 25 | $0 |
| Starter | 3 | 5 | 250 | $19/month or $180/year (pricing page) |
| Pro | Unlimited | Unlimited | Unlimited | $129/month or $1,236/year (pricing page) |

**Prices live only in Polar** and on the pricing page ([`resources/views/Pricing.blade.php`](../../resources/views/Pricing.blade.php)). Marthire never reads an amount; it maps Polar product IDs to a plan. If you change a price in Polar, update the pricing page too.

### What each limit blocks

| Limit | Checked when | What the user sees |
| --- | --- | --- |
| Team members | Inviting a teammate (team page and onboarding) | "Your plan includes N team members. Upgrade your … plan in Billing to add more." |
| Open jobs | Publishing a new job, or publishing a draft/closed job | "Your plan allows N open jobs at a time … You can still save this job as a draft." |
| Applicants per job per month | Opening the apply page and submitting an application | The applicant is sent back to the job: "This role has reached its application limit for this month. Please check back later." |

Counting rules:

- **Seats** = all members (active and suspended) + pending, unexpired invitations. Re-sending an invitation to the same email replaces the old one, so it does not use a second seat.
- **Open jobs** = jobs with status `open`. Drafts, closed and suspended jobs don't count. Re-saving a job that is already open is always allowed.
- **Applicants** = applications to that job submitted since the start of the current calendar month (server time zone).

Job publishing locks the organization row, so two people publishing at the same moment cannot both slip past the limit.

### Subscription status → plan

| Polar `status` | Marthire plan |
| --- | --- |
| `active`, `trialing` | The plan the product belongs to |
| `past_due` | Keeps the paid plan while Polar retries the card. The Billing page asks the owner to update the card. |
| `canceled` with `cancel_at_period_end: true` | Keeps the paid plan until the period ends. Billing shows "Ends <date>". |
| `canceled` (ended), `unpaid`, `incomplete`, `incomplete_expired`, `paused`, `trial_ended` | Free |
| Any status, but the product is not one of ours | Free (logged as an error) |

---

## 3. Set up Polar (sandbox first)

Polar has a separate **sandbox** at <https://sandbox.polar.sh> with its own account, organization, products, tokens and webhooks. Nothing carries over from sandbox to production, and a production token does not work in sandbox. Do everything below in sandbox first, then repeat it in production when you go live (section 6).

### 3.1 Create the products

In the Polar dashboard, go to **Products** and create four **recurring** products:

| Product | Billing | Price |
| --- | --- | --- |
| Marthire Starter (monthly) | Every month | $19 |
| Marthire Starter (yearly) | Every year | $180 |
| Marthire Pro (monthly) | Every month | $129 |
| Marthire Pro (yearly) | Every year | $1,236 |

Copy each product's **ID** (a UUID). You'll put them in `.env` in section 4.

Notes:

- The monthly product is required for an upgrade button to appear. The yearly option appears only if its product ID is set.
- Don't add Polar *benefits* for plan features. Marthire enforces limits itself and ignores benefit events.
- If you archive a product and create a new one, add the new ID to `.env`. Keep the old ID in the config while any organization still subscribes to it (see section 9).

### 3.2 Create an access token

Go to **Settings** of your Polar organization and create an **Organization Access Token** with these scopes:

- `checkouts:write`: start a checkout
- `customer_sessions:write`: open the customer portal
- `subscriptions:write`: change a plan or cancel a scheduled change (section 10)

A token without `subscriptions:write` gets **403** on every plan change.

Copy the token (it starts with `polar_oat_`). Polar shows it once.

### 3.3 Create the webhook endpoint

Go to **Settings → Webhooks → Add Endpoint**:

| Field | Value |
| --- | --- |
| URL | `https://<your-domain>/webhooks/polar`. It must be HTTPS and reachable from the internet. For local testing, see section 5.1. |
| Format | **Raw** |
| Secret | Let Polar generate it and copy it. It goes in `POLAR_WEBHOOK_SECRET`. |
| Events | `subscription.created`, `subscription.active`, `subscription.updated`, `subscription.canceled`, `subscription.uncanceled`, `subscription.past_due`, `subscription.revoked` |

Other events are accepted and stored, but Marthire ignores them. Leave them off to keep the log small.

Set the endpoint's **API version** to the same version as `POLAR_API_VERSION` (default `2026-10`). Marthire sends that version in the `Polar-Version` header on every API call, so Polar's next default version (2027-01 becomes the default on 1 January 2027) cannot change payloads without warning. Marthire reads these subscription fields, which 2026-10 and 2027-01 both have: `id`, `status`, `product_id`, `customer_id`, `customer.external_id`, `metadata.organization_id`, `current_period_start`, `current_period_end`, `cancel_at_period_end`, `discount_id`, `pending_update`, `created_at`, `modified_at`. To move to a newer version, change both together and run the tests in section 5.2.

### 3.4 Subscription settings

In **Settings → Subscriptions**:

| Setting | Value | Why |
| --- | --- | --- |
| **Changes → default proration behavior** | `auto` | A safety net only. Marthire always sends an explicit behavior; `auto` covers any change made elsewhere (charge upgrades now, schedule downgrades). |
| **Allow multiple subscriptions** | Off (Polar's default) | One subscription per organization. Plan changes update it in place. |

In **Settings → Customer portal**, turn **off** "Enable subscription plan changes". Customers keep cancel, resume, invoices and card updates in the portal, but change plans in Marthire, which checks plan limits, shows the cost first and handles the mixed cases (section 10). If you leave it on, Marthire still stays in sync through `subscription.updated`.

---

## 4. Configure Marthire

### 4.1 Environment variables

Add these to `.env` (they are listed in `.env.example`):

```dotenv
# sandbox | production
POLAR_SERVER=sandbox
POLAR_ACCESS_TOKEN=polar_oat_...
POLAR_WEBHOOK_SECRET=...
POLAR_PRODUCT_STARTER_MONTHLY=<uuid>
POLAR_PRODUCT_STARTER_YEARLY=<uuid>
POLAR_PRODUCT_PRO_MONTHLY=<uuid>
POLAR_PRODUCT_PRO_YEARLY=<uuid>
# optional
POLAR_API_VERSION=2026-10
POLAR_NON_CARRYOVER_DISCOUNTS=
```

| Variable | Used for |
| --- | --- |
| `POLAR_SERVER` | `sandbox` calls `https://sandbox-api.polar.sh`; `production` calls `https://api.polar.sh`. Any other value means sandbox. |
| `POLAR_ACCESS_TOKEN` | Bearer token for checkout and portal calls. If it's empty, upgrade buttons become "Contact us to upgrade" and checkout is refused. |
| `POLAR_WEBHOOK_SECRET` | Verifies webhook signatures. If it's empty, every webhook is rejected. |
| `POLAR_PRODUCT_*` | Maps Polar products to plans. A plan with no monthly product ID shows "Contact us to upgrade". |
| `POLAR_API_VERSION` | Sent as the `Polar-Version` header. Default `2026-10`. Keep it equal to the webhook endpoint's API version. Empty sends no header (Polar's current default). |
| `POLAR_NON_CARRYOVER_DISCOUNTS` | Comma-separated Polar discount IDs that must not follow a customer to another plan, such as a Starter-only promo. They are removed (`discount_id: null`) when that subscription changes plan. Polar otherwise keeps a discount across plan changes, and a "once" discount would cover a whole yearly charge after a monthly → yearly switch. |
| `BILLING_PRICE_*` | Optional. Plan prices in cents (`BILLING_PRICE_STARTER_MONTHLY`, `_YEARLY`, `BILLING_PRICE_PRO_MONTHLY`, `_YEARLY`), used **only** for the estimate shown before a plan change. Defaults match the pricing page (1900, 18000, 12900, 123600). Polar's price is what is charged. |

Then clear the cached config:

```powershell
php artisan config:clear
```

On servers that cache config, run `php artisan config:cache` after changing `.env`.

### 4.2 Database

```powershell
php artisan migrate
```

This runs `2026_12_14_090413_add_billing_to_organizations`, which:

- adds to `organizations`: `plan` (default `free`), `polar_customer_id` (unique), `polar_subscription_id` (unique), `polar_product_id`, `subscription_status`, `subscription_ends_at`, `subscription_cancel_at_period_end`, `polar_synced_at`;
- creates `webhook_calls`, the log of every verified webhook.

and `2026_12_16_090000_add_plan_change_fields_to_organizations`, which adds four nullable columns for section 10: `pending_plan_product_id` and `pending_plan_change_at` (a change scheduled for renewal), `subscription_period_starts_at` (for the cost estimate) and `polar_discount_id`.

and `2026_12_16_100000_add_billing_email_to_member_preferences`, which adds the nullable `billing_email` column to `organization_member_preferences` (section 11).

All three migrations add a column or table only when it is missing, so they are safe on a server that ran an earlier Polar migration. If you cannot run artisan on the server, the equivalent SQL is the same `ALTER TABLE organizations ADD ...` for each column.

Every existing organization starts on **Free**. To grant a plan by hand (for example to a pilot customer before payment), see section 7.4.

### 4.3 Queue worker

Webhooks are verified and stored during the request, then processed by `ProcessPolarWebhook` on the queue. Polar waits at most 10 seconds for a response, so the slow part must not run in the request. In any environment that receives webhooks, run a worker:

```powershell
php artisan queue:work --tries=5
```

Keep it running under a process manager (Supervisor, systemd, Forge, etc.). Without a worker, webhooks are stored but **plans never change**.

The job retries up to 5 times, waiting 10 s, 60 s, 5 min and 15 min.

### 4.4 Scheduler

`routes/console.php` deletes `webhook_calls` rows older than 30 days, daily:

```php
Schedule::command('model:prune', ['--model' => [WebhookCall::class]])->daily()->withoutOverlapping()->onOneServer();
```

This needs the Laravel scheduler running (`php artisan schedule:run` every minute, or `schedule:work`). Change the retention with `delete_after_days` in `config/webhook-client.php`.

### 4.5 CSRF

`bootstrap/app.php` excludes `webhooks/polar` from CSRF checks, because Polar can't send a CSRF token. The signature check replaces it.

---

## 5. Test the full flow

### 5.1 Make your local app reachable

Polar must reach your webhook URL over HTTPS. Locally, expose `php artisan serve` (port 8000) with a tunnel such as ngrok or Cloudflare Tunnel, then use `https://<tunnel-host>/webhooks/polar` as the sandbox endpoint URL. Set `APP_URL` to the tunnel URL so checkout's return links point back to it.

You don't need a tunnel to test checkout itself. Without one, the plan just won't change until a webhook gets through.

### 5.2 End to end in sandbox

1. Start the app, a queue worker and the tunnel.
2. Log in as an organization **owner** whose onboarding is complete.
3. Open **Account → Billing**. You should see **Free**, "1 of 1" team members, and upgrade buttons for Starter and Pro.
4. Choose **Monthly** under Starter and click **Upgrade to Starter**. You land on Polar's sandbox checkout with your email prefilled and locked.
5. Pay with test card `4242 4242 4242 4242`, any future expiry, any CVC.
6. Polar sends you back to `/organisations/billing?checkout=1`. Until the webhook is processed, a "We are confirming your payment" notice shows.
7. Refresh. The plan shows **Starter**, with "Renews <date>", and Team members shows "of 3".
8. Click **Manage subscription**. The Polar customer portal opens. Cancel the subscription there.
9. Back in Billing, the plan stays **Starter** and shows "Ends <date>". When Polar revokes the subscription, it returns to **Free**. In sandbox you can revoke immediately from the subscription page in the Polar dashboard.

Check at each step:

```powershell
php artisan tinker --execute="dump(App\Models\Organization::find(ORG_ID)->only(['plan','subscription_status','polar_customer_id','polar_subscription_id','subscription_ends_at','subscription_cancel_at_period_end']));"
```

### 5.3 Limits

On a Free organization:

- Invite a teammate → refused with the upgrade message.
- Publish a third job while two are open → refused; **Save as draft** works.
- Set the applicant cap low to try it: in `config/billing.php`, set `free.limits.applicants_per_job_month` to `1`, apply twice from two applicant accounts, and check the second one is sent back to the job page. Change it back afterwards.

### 5.4 Automated tests

```powershell
php vendor/bin/pest tests/Feature/Billing
```

These tests cover, without network access (Polar calls are faked with `Http::fake`):

- signed webhooks upgrade an organization; wrong signatures are rejected and nothing is stored; legacy secrets are accepted;
- revoke → Free; cancel at period end keeps the plan; late, older events are ignored; unknown products never grant a plan; other event types are ignored;
- the Billing page, owner-only access, checkout request contents, refusing a second subscription, a Polar outage, and the portal;
- the seat, open-job and applicant limits;
- plan changes (`PlanChangeTest.php`): which change applies now and which at renewal (all 11 combinations, including the mixed moves), the cost estimate, the exact Update Subscription request (`invoice` / `next_period`, `Polar-Version` header), scheduled changes and cancelling them, a declined card (402, nothing changes, nothing retried), a locked subscription (409, one retry), discount removal, and that a subscribed organization never reaches checkout.

`tests/Feature/Organizations/JobManagementTest.php` also covers the open-job limit through the publish form.

In tests, `organizationWithOwner()` creates a **Free** organization. Pass a plan when a test needs more room: `organizationWithOwner(OrganizationPlan::Pro)`.

---

## 6. Go live

1. In **production** Polar (<https://polar.sh>), finish the organization's payout and identity setup that Polar asks for.
2. Repeat section 3 there: create the four products, a production access token (with all three scopes, including `subscriptions:write`), a webhook pointing at your production domain with the same API version as `POLAR_API_VERSION`, and the subscription and portal settings in 3.4.
3. Update production `.env`:
   ```dotenv
   POLAR_SERVER=production
   POLAR_ACCESS_TOKEN=<production token>
   POLAR_WEBHOOK_SECRET=<production webhook secret>
   POLAR_PRODUCT_STARTER_MONTHLY=<production uuid>
   POLAR_PRODUCT_STARTER_YEARLY=<production uuid>
   POLAR_PRODUCT_PRO_MONTHLY=<production uuid>
   POLAR_PRODUCT_PRO_YEARLY=<production uuid>
   ```
4. Run `php artisan migrate --force` and `php artisan config:cache`. Restart the queue workers (`php artisan queue:restart`).
5. Confirm the scheduler and a queue worker are running.
6. Make one real purchase with your own card, check the plan changes, then refund and cancel it in Polar.
7. Check that the pricing page prices match the Polar products.

Sandbox and production IDs are different. A production server holding sandbox product IDs leaves every paid subscription on **Free**, with "product that is not mapped to a plan" in the log.

---

## 7. Operations and troubleshooting

### 7.1 Where to look

| Question | Where |
| --- | --- |
| Did Polar send the event? | Polar dashboard → Settings → Webhooks → your endpoint → deliveries |
| Did Marthire accept it? | `webhook_calls` table. One row per verified delivery, with `payload` and any `exception`. |
| Did it fail while processing? | `failed_jobs` table and `storage/logs/laravel.log` |
| What plan does an organization have? | `organizations.plan`, `subscription_status`, `polar_synced_at` |

Useful log messages:

| Message | Meaning |
| --- | --- |
| `Polar subscription event without a Marthire organization.` | The customer has no `external_id` and the subscription has no `organization_id` metadata. It was probably created outside Marthire's checkout. |
| `Polar subscription event for an unknown organization.` | The organization ID no longer exists. |
| `Polar subscription for a product that is not mapped to a plan.` | A `POLAR_PRODUCT_*` ID is missing or wrong, or the server holds sandbox IDs. |
| `Polar checkout failed.` / `Polar customer portal failed.` | The Polar API call failed: wrong token or scope, wrong `POLAR_SERVER`, or Polar is unavailable. The user saw a "try again" message. |

### 7.2 Common problems

**Paid, but the plan is still Free**
1. Is a queue worker running? Look for unprocessed jobs and for rows in `failed_jobs`.
2. Is there a row in `webhook_calls`? If not, check the delivery in Polar. A **500** response usually means a bad signature: the secret in `.env` doesn't match the endpoint, or config is cached with an old value (`php artisan config:clear`).
3. Look for "not mapped to a plan" in the log and check the product IDs.

**Every webhook gets 500**
The signature check fails. Make sure `POLAR_WEBHOOK_SECRET` is the secret of *this* endpoint in *this* environment (sandbox or production), then clear the config cache. Both current secrets and legacy secrets (created before 8 September 2026) are supported.

**Polar disabled the endpoint**
Polar retries a failed delivery up to 9 times with growing delays (10 attempts in all). After 10 events in a row fail every attempt, it disables the endpoint and emails the organization members. Fix the cause, re-enable the endpoint in Polar's webhook settings, then redeliver the failed events from the deliveries list.

**"Contact us to upgrade" instead of an upgrade button**
`POLAR_ACCESS_TOKEN` or that plan's monthly product ID is empty, or config is cached.

**"Your organization already has a subscription"**
Marthire refuses a second checkout while an organization is on a paid plan, so a customer can't end up paying twice. Plan changes between Starter and Pro happen in **Manage subscription**.

**"There is no subscription to manage yet"**
`polar_customer_id` is empty. No subscription webhook has arrived for this organization yet.

### 7.3 Replaying events

Both of these are safe. Each subscription event carries the whole subscription and *sets* the organization's state, and events older than the last one applied (by Polar's `modified_at`) are skipped.

- **From Polar:** redeliver the event from the endpoint's deliveries list.
- **From Marthire:** re-run a stored call:
  ```powershell
  php artisan tinker --execute="App\Jobs\ProcessPolarWebhook::dispatchSync(Spatie\WebhookClient\Models\WebhookCall::findOrFail(CALL_ID));"
  ```

### 7.4 Changing an organization's plan by hand

Billing columns can't be mass-assigned (they're kept out of `$fillable` on purpose). Use `forceFill`:

```powershell
php artisan tinker --execute="App\Models\Organization::findOrFail(ORG_ID)->forceFill(['plan' => 'pro'])->save();"
```

A manual plan stays until the next subscription webhook for that organization, which overwrites it. Only do this for organizations without a Polar subscription, such as pilots or invoiced customers.

### 7.5 Security notes

- The webhook route has no login. It is protected by Standard Webhooks signatures (`webhook-id`, `webhook-timestamp`, `webhook-signature`). The library also rejects timestamps more than 5 minutes old or in the future, which stops replayed requests.
- Unsigned or wrongly signed requests are rejected before anything is stored.
- Checkout and portal links are only accepted if they start with `https://`.
- Billing actions are owner-only through the policy and rate limited to 10 per minute per user.
- Marthire never stores card details or amounts.

---

## 8. Code reference

| File | Role |
| --- | --- |
| `config/billing.php` | Plans, limits, product ID mapping, Polar token, secret and server |
| `config/webhook-client.php` | The `polar` webhook config: secret, validator, stored headers, processing job, 30-day retention |
| `app/Enums/OrganizationPlan.php` | `free` / `starter` / `pro`, with `limit()`, `productId()`, `isPaid()`, `forProduct()` |
| `app/Services/Billing/PlanLimits.php` | Usage counts and the three limit checks |
| `app/Services/Billing/PolarClient.php` | Polar API calls, pinned with `Polar-Version`: `checkoutUrl()` (`POST /v1/checkouts/`), `customerPortalUrl()` (`POST /v1/customer-sessions/`), `changeSubscription()` and `cancelScheduledChange()` (`PATCH /v1/subscriptions/{id}`). Only connection failures are retried, and never for a call that can charge. |
| `app/Services/Billing/PlanChangeService.php` | Decides whether a change applies now or at renewal, estimates the cost, sends it to Polar and applies Polar's answer |
| `app/Services/Billing/PlanChange.php` | One proposed change: target plan and period, timing, estimate, over-limit warnings |
| `app/Services/Billing/PolarSignatureValidator.php` | Verifies Standard Webhooks signatures, current and legacy secrets |
| `app/Jobs/ProcessPolarWebhook.php` | Queued handler. Sends the seven `subscription.*` events to the sync and ignores everything else. |
| `app/Services/Billing/PolarSubscriptionSync.php` | Finds the organization, ignores stale events and sets plan and status fields under a row lock, then hands the before and after state to `BillingNotifications` |
| `app/Services/Billing/BillingNotifications.php` | Turns a change of billing state into notices (section 11) |
| `app/Http/Controllers/OrganizationBillingController.php` | Billing page, checkout and portal |
| `app/Policies/OrganizationPolicy.php` → `manageBilling` | Owner-only access (`manage_billing` in `OrganizationPermissions`) |
| `resources/views/organisations/billing/show.blade.php` | Billing page, with the scheduled-change banner and plan-change buttons |
| `resources/views/organisations/billing/change.blade.php` | Confirmation page shown before every plan change |
| `resources/views/layouts/navigation.blade.php` | "Billing" link, shown when the user `can('manageBilling', …)` |
| `database/migrations/2026_12_14_090413_add_billing_to_organizations.php` | Billing columns and `webhook_calls` |

Where the limits are enforced:

| Limit | Code |
| --- | --- |
| Seats | `OrganizationTeamService::invite()` → `PlanLimits::assertCanInviteMember()` |
| Open jobs | `JobController::store()` and `JobController::update()` → `PlanLimits::assertCanOpenJob()` |
| Applicants | `JobApplicationController::create()` (redirect) and `ApplicationFormService::submit()` (refuse) → `PlanLimits::acceptsMoreApplications()` |

Routes:

| Method and path | Name |
| --- | --- |
| `POST /webhooks/polar` | `webhook-client-polar` (registered with `Route::webhooks('webhooks/polar', 'polar')`) |
| `GET /organisations/billing` | `organisations.billing.show` |
| `POST /organisations/billing/checkout` | `organisations.billing.checkout` (fields: `plan` = `starter`/`pro`, `interval` = `monthly`/`yearly`) |
| `POST /organisations/billing/portal` | `organisations.billing.portal` |
| `GET /organisations/billing/change` | `organisations.billing.change.confirm` (query: `plan`, `interval`, optional `timing=renewal`) |
| `POST /organisations/billing/change` | `organisations.billing.change` (fields: `plan`, `interval`, optional `timing` = `now`/`renewal`) |
| `POST /organisations/billing/change/cancel` | `organisations.billing.change.cancel` |

Billing routes need a verified, active organization account with completed onboarding.

### What the checkout request sends

```json
{
  "products": ["<product id>"],
  "external_customer_id": "<organization id>",
  "customer_email": "<owner email>",
  "customer_name": "<organization name>",
  "is_business_customer": true,
  "metadata": { "organization_id": 123, "started_by": 45 },
  "success_url": "https://<app>/organisations/billing?checkout=1",
  "return_url": "https://<app>/organisations/billing"
}
```

---

## 9. Changing plans, limits or prices

- **Change a limit:** edit `limits` in `config/billing.php`, update the pricing page and the plan cards' copy if needed, then `php artisan config:cache`. The change applies immediately to new actions.
- **Change a price:** change it in Polar (create a new price or product as Polar requires) and update `Pricing.blade.php`. If you create new products, add their IDs.
- **Keep old products mapped:** existing subscribers stay on their old product. A plan's `products` array can hold more than `monthly` and `yearly`. `OrganizationPlan::forProduct()` checks every value, so add the old ID under another key:
  ```php
  'products' => [
      'monthly' => env('POLAR_PRODUCT_STARTER_MONTHLY'),
      'yearly' => env('POLAR_PRODUCT_STARTER_YEARLY'),
      'monthly_2026' => env('POLAR_PRODUCT_STARTER_MONTHLY_2026'), // legacy subscribers
  ],
  ```
  Only `monthly` and `yearly` are offered at checkout.
- **Add a plan:** add a case to `OrganizationPlan`, an entry in `config/billing.php`, products in Polar, and the plan to the pricing page. Checkout validation in `OrganizationBillingController::checkout()` lists the purchasable plans explicitly, so add it there too.

---

## 10. Subscribers changing plans

Polar allows one active subscription per customer, and each organization is one Polar customer. A new checkout for an organization that already subscribes is refused by Polar ("You have an active plan"). So Marthire never starts a second checkout: it changes the existing subscription with Polar's Update Subscription API (`PATCH /v1/subscriptions/{id}` with `product_id` and `proration_behavior`). The subscription keeps its ID, customer, invoices and payment method.

The reasoning and sources are in `reports/Polar plan change strategy.md`.

### 10.1 When a change applies

| From → to | Applies | Polar behavior | Charged |
| --- | --- | --- | --- |
| Starter → Pro (same period) | Now | `invoice` | The prorated difference, now |
| Monthly → yearly (same plan, or Starter monthly → Pro yearly) | Now | `invoice` | The yearly price minus the unused part of the month, now. The billing period restarts today. |
| Pro → Starter (same period) | At renewal | `next_period` | The new price on the renewal date |
| Yearly → monthly (same plan) | At renewal | `next_period` | The monthly price when the paid year ends |
| Pro monthly → Starter yearly | At renewal | `next_period` | Polar's `auto` would charge a full Starter year now and drop Pro at once |
| Starter yearly → Pro monthly | At renewal | `next_period` | The billing page also offers Pro yearly, which applies now |

Rules behind the table (`PlanChangeService::build()`): a higher plan without a shorter period, or a longer period on the same plan, is an upgrade and applies now; everything else waits for renewal. Any upgrade can also be deferred with **Switch at renewal instead** (`timing=renewal`).

Marthire sends the behavior explicitly instead of `auto`, which Polar only accepts from API 2027-01 and which classifies the mixed cases differently.

### 10.2 What the customer sees

1. On **Billing**, each paid plan card lists the other plan and period options, each with "Starts now, difference charged today" or "Starts at renewal, no charge today".
2. Choosing one opens a confirmation page: when it takes effect, about how much is charged today, the next charge and its date, any usage above the new plan's limits, and a warning if it replaces a scheduled change. Estimates use Polar's per-second proration with the `prices` in `config/billing.php`, before tax and discounts; Polar's charge is authoritative.
3. **Confirm and pay** (or **Schedule change**) sends the update. Polar's answer is applied to the organization at once through `PolarSubscriptionSync::apply()`, and the `subscription.updated` webhook confirms it. The existing stale-event guard ignores whichever of the two arrives second.
4. A scheduled change shows a banner, "Your plan changes to … on …", with **Cancel scheduled change** (`pending_update: null`). Polar keeps one scheduled change; a new change replaces it.

### 10.3 Failures

| Polar answer | What happens |
| --- | --- |
| **402** (card declined or the bank needs verification) | Polar applies nothing. The confirmation page says the plan has not changed and offers **Update card** (portal) and **Switch at renewal instead**. The request is never retried automatically, so a charge cannot be attempted twice. |
| **409** (subscription locked by another update) | Retried once after a second, then shown as "try again in a moment". |
| **403** | The subscription can no longer be changed, for example because it was cancelled. |
| Anything else or no answer | "Your plan has not changed"; logged as `Polar plan change failed.` |

Changes are refused before calling Polar when the subscription is set to end (resume it in the portal first), when the target is the current plan or the already-scheduled change, or when the subscription's product is not one of ours.

### 10.4 Downgrades below current usage

Nothing is removed. The confirmation page lists members and open jobs above the new plan's limits. Once the change applies, the existing limits block new invitations and new open jobs until usage fits, and the Billing page shows a notice. Moving to **Free** is a cancellation in the portal; the paid plan lasts until the end of the paid period.

### 10.5 Testing plan changes in sandbox

1. Subscribe an organization to Starter monthly with the test card `4242 4242 4242 4242`.
2. Switch to Pro monthly: the confirmation shows a charge; after confirming, the plan is Pro at once and Polar shows an order with billing reason `subscription_update`.
3. Switch to Starter monthly: the banner shows the scheduled change; the plan stays Pro. Cancel it and check the banner disappears.
4. Card `4000 0000 0000 0341` attaches but declines later charges: use it to see the 402 handling on an upgrade.

## 11. Billing notifications

Members who may manage billing (roles holding `manage_billing`, today the owner) are told about every change to the subscription. Other members never see these notices. Platform administrators get a separate set (11.4).

### 11.1 What is announced

| Event | Title | Email |
| --- | --- | --- |
| First paid plan (checkout completed) | Subscription active | If billing emails are on |
| Plan or billing period changed now, or a scheduled change applied at renewal | Plan changed | If billing emails are on |
| Downgrade or period change scheduled for renewal | Plan change scheduled | If billing emails are on |
| Scheduled change cancelled | Scheduled plan change cancelled | If billing emails are on |
| Subscription set to end (cancelled in the portal) | Subscription set to end | If billing emails are on |
| Cancellation withdrawn | Subscription resumed | If billing emails are on |
| Renewal payment failed (`past_due`) | Payment failed | **Always** |
| Payment collected after a failure | Payment received | If billing emails are on |
| Subscription ended, organization back on Free | Subscription ended | **Always** |

Every notice appears in the bell and on the Notifications page and links to **Billing**. Emails use the standard alert email (`WorkflowAlertMail`) through the notification outbox.

### 11.2 How notices are produced

`PolarSubscriptionSync::apply()` snapshots the organization's billing fields before saving and passes the snapshot and the saved organization to `BillingNotifications::announce()`. Notices come from what changed, not from the webhook's name, so:

- a change confirmed twice (Polar's answer to a plan change, then the `subscription.updated` webhook) is announced once, because the second update changes nothing;
- stale or ignored events (older than the last sync, or for an old subscription) are skipped before this point and announce nothing;
- a failure while notifying is logged as `Billing notification failed.` and never undoes the plan change.

### 11.3 Email preferences

Settings → Notifications has a **Billing and subscription** row, shown only to members who manage billing. It follows the usual rules: an account preference (off by default) and a per-organization override. "Payment failed" and "Subscription ended" ignore the preference, because both need action and can cost the organization its plan.

On shared hosting with `QUEUE_CONNECTION=sync`, emails are sent after the response to the webhook, as for other notifications; pending ones are retried by the outbox.

### 11.4 Platform administrators

Admins get their own notices (category **Organization subscriptions**) for the events that matter platform-wide. Each names the organization and plan and links to Admin → Organizations.

| Event | Admin notice |
| --- | --- |
| First paid plan | New subscription |
| Plan or period changed (now or at renewal) | Subscription plan changed |
| Cancelled in the portal | Subscription cancelled (with the date it ends) |
| Cancellation withdrawn | Subscription cancellation withdrawn |
| Renewal payment failed | Subscription payment failed |
| Subscription ended, back on Free | Subscription ended |

Scheduled changes and recovered payments are not sent to admins. Admin emails follow the admin's **Organization subscriptions** setting in Settings → Notifications (off by default); none are forced. The category needs no database change.

### 11.5 SQL for servers without artisan

```sql
ALTER TABLE organization_member_preferences ADD COLUMN billing_email TINYINT(1) NULL;
INSERT INTO migrations (migration, batch)
SELECT '2026_12_16_100000_add_billing_email_to_member_preferences', COALESCE(MAX(batch), 0) + 1 FROM migrations;
```
