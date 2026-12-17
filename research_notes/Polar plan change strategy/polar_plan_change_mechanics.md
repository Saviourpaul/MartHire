# Polar plan-change mechanics (upgrades, downgrades, monthly <-> yearly) as of December 2026

Context: Laravel SaaS, 1 organization = 1 Polar customer, Starter and Pro each sold as separate monthly and yearly products. Research date 2026-12-16. "Documented" = stated in polar.sh docs/API reference; "Code" = read in polarsource/polar `main` source; "Inferred" = my reasoning.

## 1. Update Subscription endpoint, scope, API version selection

### Takeaway
Plan changes are done with `PATCH /v1/subscriptions/{id}` (scope `subscriptions:write`), sending `product_id` (+ optional `proration_behavior`). A monthly <-> yearly switch is just a product change because a product's interval is fixed. The API version is chosen per request with the `Polar-Version: YYYY-MM` header. 2026-10 is Current now, and 2027-01 (which adds `auto` proration) becomes Current on 1 January 2027.

### Cited Findings
- Endpoint `PATCH /v1/subscriptions/{id}`, base URLs `https://api.polar.sh` and `https://sandbox-api.polar.sh`. Required scope is `subscriptions:write` (OIDC, PAT or OAT tokens). — [API ref: Update Subscription](https://polar.sh/docs/api-reference/subscriptions/update)
- The body is one of nine mutually exclusive schemas:
  - Base: `metadata`, `product_id`, `proration_behavior`, `discount_id`, `trial_end`
  - Seats: `seats` (+ `proration_behavior`)
  - Units: `units` (+ `proration_behavior`)
  - Billing period: `current_billing_period_end`
  - Cancel: `cancel_at_period_end`
  - Revoke: `revoke: true`
  - Pause: `pause_at_period_end`
  - Resume: `resume: true`
  - Clear pending update: `pending_update: null`

  If `proration_behavior` is omitted, the organization default is used. — [API ref](https://polar.sh/docs/api-reference/subscriptions/update)
- Documented error responses:
  - 402 `PaymentFailed` / `PaymentActionRequired`: "The charge failed, or requires customer authentication that can't be completed off-session."
  - 403 `AlreadyCanceledSubscription` / `InactiveSubscription` / `PaymentNotReady`
  - 404 `ResourceNotFound`
  - 409 `SubscriptionLocked` ("pending an update") / `SubscriptionNotScheduledToCancel`
  - 422 validation error

  — [API ref](https://polar.sh/docs/api-reference/subscriptions/update)
- The billing interval is fixed once a product is created. — [Subscriptions intro](https://polar.sh/docs/features/subscriptions/introduction)
- Requirements for the target product: it must be recurring, in the subscription's currency, and not pay-what-you-want. The subscription must not be canceled, scheduled to cancel, or `trial_ended` (uncancel it first). — [Manage subscriptions](https://polar.sh/docs/features/subscriptions/manage)
- Seat-based and unit-based products:
  - Non-seat -> seat-based is allowed, but seat-based -> non-seat is not, and the change must apply now.
  - Moving to a unit-based product starts at its minimum quantity and cannot use `next_period`.

  — [Manage subscriptions](https://polar.sh/docs/features/subscriptions/manage)
- How the API version is selected:
  - Set it with the `Polar-Version` request header in `YYYY-MM` format.
  - If the header is omitted, Polar uses "Current".
  - A malformed, unknown or removed version returns `404 Not Found`.
  - Three slots exist at a time: Current (stable, default), Deprecated (removed at the next quarterly release), and Next ("In development and may introduce breaking changes at any time").
  - Releases ship in the first week of January, April, July and October.
  - Webhook endpoints have their own `api_version`. It defaults to Current, and changing it affects only events created afterwards.

  — [API versioning](https://polar.sh/docs/api-reference/versioning)
- Versioned SDK clients set the header automatically: `from polar.v2026_10 import Polar` and `@polar-sh/sdk/2026-10`. — [API versioning](https://polar.sh/docs/api-reference/versioning)
- The API changelog says 2026-10 "becomes Current on October 1st" and 2027-01 "becomes Current on January 1, 2027".
  - 2027-01 adds `auto` proration and `pending_update.discount_id` / `discount_unset`.
  - It also removes `user_id`/`user`/`price_id`/`price` from subscriptions (use `prices`), `amount` from orders (use `net_amount`), and `price_id` from customer-state active subscriptions.
  - Webhook payloads gain `event_id` for deduplication.

  — [API changelog](https://polar.sh/docs/changelog/api)
- The documented cURL example sends `Authorization: Bearer ...`, `Polar-Version: 2026-10` and `Content-Type: application/json` to `PATCH https://sandbox-api.polar.sh/v1/subscriptions/$ID` with `"proration_behavior": "invoice"`. — [Proration guide](https://polar.sh/docs/guides/proration-for-subscription-changes)

### Inferences
- In December 2026, a raw HTTP call without the header gets 2026-10. After 1 January 2027 it silently gets 2027-01, which removes fields such as subscription `price_id` and order `amount`. A Laravel integration should pin `Polar-Version` explicitly, and also pin `api_version` on its webhook endpoint, so the upgrade can be planned.
- To use `auto` per request before January, the request must send `Polar-Version: 2027-01`. That version is "Next" until 1 January 2027 and may still change.

### Gaps
- The removal date for 2026-10 is not explicitly stated. Per the quarterly policy it should be removed when the next version after 2027-01 ships (around April 2027). This is inferred, not documented.
- The exact conditions under which 409 `SubscriptionLocked` is raised were not found in the docs or in the source excerpts read. See section 3.

## 2. Proration behaviors, organization default, `auto` classification, payment failure

### Takeaway
There are four GA behaviors (`invoice`, `prorate`, `next_period`, `auto`) plus a preview, feature-flagged `reset`. The organization default is `prorate` for new organizations, and it can be set in Settings -> Subscriptions or through the API. `auto` charges upgrades immediately and schedules downgrades, and it treats monthly -> yearly as an upgrade whatever the price. Interval changes turn `prorate` into an immediate charge. A failed immediate charge rejects the update and leaves the subscription unchanged.

### Cited Findings
- **`invoice`** ("Prorate & charge now"): the change applies now, and the difference is charged or credited immediately. — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- **`prorate`** ("Prorate on next invoice"): the change applies now, and the difference is added to the next scheduled invoice. The billing cycle does not change. "This is the default for new organizations." — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- **`next_period`** ("Schedule for next cycle"): the change is stored as a pending update and applied at the start of the next period. No proration. — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- **`auto`** ("Prorate upgrades, schedule downgrades"):
  - Upgrades behave like `invoice` and downgrades like `next_period`.
  - It requires API version 2027-01. The CLI and the 2026-10 SDKs don't accept it.
  - It can still be chosen as the organization default in the dashboard, and the MCP server can pass it.
  - An explicit `proration_behavior` on an update overrides `auto` for that change.

  — [Proration](https://polar.sh/docs/features/subscriptions/proration); [Proration guide](https://polar.sh/docs/guides/proration-for-subscription-changes)
- **`reset`** ("Charge full amount & reset cycle"): in preview. The full new plan price is charged now and the cycle restarts, with no proration. — [Proration](https://polar.sh/docs/features/subscriptions/proration)
  - Code: `reset` is gated on the organization feature flag `reset_proration_behavior_enabled`. It skips credit entries and uses `proration_factor = Decimal(1)`. — [service.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/service.py); [update.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/update.py)
- **Organization default**:
  - Dashboard: Settings -> Subscriptions -> "Changes" (saves automatically).
  - API: `subscription_settings.proration_behavior` on Update Organization. All `subscription_settings` fields are required in that call.
  - The default also applies to Customer Portal plan changes.

  — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- **How `auto` classifies a change**:
  - Longer interval (monthly -> yearly) is an upgrade and shorter is a downgrade, "regardless of price".
  - At the same interval, a higher or equal price is an upgrade and a lower price is a downgrade.
  - Moving to seat- or unit-based pricing always applies now.
  - Adding seats or units is an upgrade and removing them is a downgrade.
  - During a trial every change applies now.

  — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- Code confirms the `auto` classification:
  - `resolve_proration_behavior` passes explicit modes through. A trialing subscription returns `invoice`.
  - `_is_product_upgrade` compares period ends (`new_end > current_end`) when intervals differ, and `new_amount >= current_amount` at the same interval. The result is `invoice` for an upgrade and `next_period` otherwise.

  — [update.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/update.py)
- PR #16145 ("Auto proration mode"), merged 11 November 2026:
  - `auto` is resolved to a concrete behavior at change time and never stored. Events, scheduled updates and emails only see `invoice` or `next_period`.
  - It appears only in the 2027-01 OpenAPI schema. However, "validation isn't versioned", so older API versions still accept `auto`.

  — [PR #16145](https://github.com/polarsource/polar/pull/16145)
- **Interval change**: "If the billing interval changes, for example monthly to yearly, `prorate` becomes `invoice`." The reason given is that the old cycle has no next invoice to receive the difference. — [Proration](https://polar.sh/docs/features/subscriptions/proration); [Proration guide](https://polar.sh/docs/guides/proration-for-subscription-changes)
  - Code: on `is_interval_changed()` (or `reset`), the cycle is recalculated with `next_cycle_bounds` from the change date, so an interval change re-anchors the billing cycle. — [update.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/update.py)
- **Payment failure**: "With `invoice` and `prorate`, the change only applies if the immediate payment, if any, succeeds. If it fails, the API returns an error and the subscription stays as it was." The API reference maps this to HTTP 402 `PaymentFailed` / `PaymentActionRequired`, which covers SCA that can't be completed off-session. — [Proration](https://polar.sh/docs/features/subscriptions/proration); [API ref](https://polar.sh/docs/api-reference/subscriptions/update)
- **Calculation**:
  - Per-second proration: (new price × S/T) − (old price × S/T) for S seconds remaining out of T.
  - Upgrades are charged and downgrades credited.
  - A downgrade credit "is **never paid back to the card**". It goes to the customer balance. To return it, refund the pre-downgrade order. Refunds don't reclaim `prorate` credits already applied to invoices.

  — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- Code: an immediate mode that is not trialing and has billing entries sets `ctx.set_billing_effect("invoice")`, which triggers an immediate order. `next_period` adds no billing entries. Trialing subscriptions skip proration. — [service.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/service.py)

### Inferences
- For a yearly -> monthly switch under `invoice`/`prorate`, the unused yearly amount becomes a large customer-balance credit. That credit is not refunded to the card and will be consumed by future monthly invoices. This is a strong reason to schedule downgrades (`next_period`/`auto`).
- Code shows `invoice`/`prorate` both producing an immediate "invoice" billing effect only under certain conditions. The precise difference between `prorate` (entries deferred to the next invoice) and `invoice` was not fully traced in code. Rely on the docs.

### Gaps
- Whether `reset` can be enabled for an organization on request is not documented. It is "in preview" and feature-flagged.

## 3. `pending_update`: fields, lifecycle, cancellation, webhooks

### Takeaway
`next_period` (and `auto` downgrades) store a `pending_update` that applies at the next renewal. Any later update replaces it: a new scheduled change overwrites it, and an immediate change drops it. You can clear it with `{"pending_update": null}` or with "Cancel scheduled change" in the dashboard. Changes are reported through `subscription.updated`, and applying a pending change at renewal happens inside the normal cycle flow.

### Cited Findings
- `Subscription.pending_update` is a "Pending subscription update that will be applied at the beginning of the next period". It has the fields `applies_at`, `product_id`, `seats` and `units`, where null means unchanged. — [API ref](https://polar.sh/docs/api-reference/subscriptions/update)
- In 2027-01, pending updates also expose `discount_id` and `discount_unset`. `discount_unset: true` means a scheduled discount removal, while `discount_id: null` means the current discount stays. — [API changelog](https://polar.sh/docs/changelog/api); [Manage](https://polar.sh/docs/features/subscriptions/manage); [PR #16217](https://github.com/polarsource/polar/pull/16217)
- "A `next_period` change waits in the subscription's `pending_update` until the next cycle. Any new update replaces it." To drop it, send `pending_update: null`, or use dashboard **Scheduled update -> Cancel scheduled change**. — [Manage](https://polar.sh/docs/features/subscriptions/manage)
- "A new update always replaces a pending one." A scheduled `next_period` change is dropped if you submit an `invoice` or `prorate` update. — [Proration](https://polar.sh/docs/features/subscriptions/proration)
- Code: replacement works as follows.
  - A next-period update upserts the row: `subscription.pending_update = await subscription_update_repository.upsert(...)`.
  - An immediate change calls `soft_delete_unapplied_by_subscription_id(...)` and sets `pending_update = None`.
  - Exception: a seats/units change keeps a pending *product* change and only clears the pending seats/units field.

  — [service.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/service.py)
- Code: at renewal, `cycle()` runs "Apply any pending subscription update (product change, seats change)" by calling `pending_update.apply_update()`. It checks `is_interval_changed()` to decide whether to reset the cycle, then sets `pending_update = None`. — [service.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/service.py)
- "Each change sends `subscription.updated`." `subscription.updated` is a catch-all that also accompanies active, canceled, uncanceled, cycled, past_due, revoked, paused, resumed and migrated. — [Manage](https://polar.sh/docs/features/subscriptions/manage); [Webhook events](https://polar.sh/docs/integrate/webhooks/events)
- Code: `_on_subscription_updated` sends `subscription_updated` and passes `previous_product_name` when the product changed. That name is used for the "Subscription updated" email. — [service.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/service.py); [Multiple subscriptions guide](https://polar.sh/docs/guides/allow-multiple-subscriptions-per-customer)
- The API reference still lists 409 `SubscriptionLocked` ("This subscription is pending an update."). — [API ref](https://polar.sh/docs/api-reference/subscriptions/update)

### Inferences
- Webhooks on a scheduled change:
  - When the change is created: a `subscription.updated` whose payload has a non-null `pending_update`, while the product is unchanged.
  - When it is applied at renewal: `subscription.cycled` -> `subscription.updated` (new `product_id`) -> `order.created` with `billing_reason: subscription_cycle`, charged at the new product's price.

  This is inferred from the cycle code plus the documented renewal sequence. No doc page explicitly describes it.
- The docs (replace) and the API reference (409 "pending an update") conflict. The 409 is probably a concurrency or row lock while another update or cycle is in flight, not a ban on updating a subscription that has a scheduled change. This is not verified. Handle 409 with a retry/backoff and a UI message.
- Handle webhooks idempotently and order-independently: read `status`, `product_id`, `pending_update` and `current_period_end` from the payload. On 2027-01, dedupe with `event_id`.

### Gaps
- No documentation shows the exact webhook payload sequence when a pending update is applied. The exact raise condition of `SubscriptionLocked` was not located.

## 4. Webhooks and `billing_reason` for plan changes

### Takeaway
An immediate change with a charge fires `subscription.updated` and `order.created` with `billing_reason = subscription_update`. A scheduled change applied at renewal shows up in the renewal order (`subscription_cycle`). Delivery order is not guaranteed.

### Cited Findings
- `order.created` is sent "for a purchase, a new subscription, a renewal or an upgrade with an immediate proration invoice". `billing_reason` is one of `purchase`, `subscription_create`, `subscription_cycle`, `subscription_update` or `subscription_meter_cycle`. "The order might still be `pending`." — [Webhook events](https://polar.sh/docs/integrate/webhooks/events)
- A subscription upgraded or downgraded with an immediate proration invoice gets `billing_reason` `subscription_update`. — [order.created reference](https://polar.sh/docs/api-reference/webhooks/order.created) (via search snippet)
- Code: the change preview uses `billing_reason=OrderBillingReasonInternal.subscription_update`. — [service.py](https://raw.githubusercontent.com/polarsource/polar/main/server/polar/subscription/service.py)
- `subscription.cycled` is "Sent when a subscription enters a new billing period, before the renewal order exists". The renewal sequence is `subscription.cycled` -> `subscription.updated` -> `order.created`. "Don't rely on delivery order across events; read `status` and timestamps from the payload." — [Webhook events](https://polar.sh/docs/integrate/webhooks/events)

### Inferences
- Under `prorate` with an unchanged interval, no immediate order is created. The difference appears as lines on the next `subscription_cycle` order. Under `invoice`, or any interval change, an immediate `subscription_update` order is created.
- Entitlements (Starter vs Pro features) should be driven from `subscription.updated` (current `product_id`), not from `order.created`.

### Gaps
- Whether a downgrade under `invoice` that produces only a credit creates an `order.created` (negative or zero order) is not documented.

## 5. Customer Portal plan changes

### Takeaway
The portal's plan-change setting is on by default. It lets customers switch to any other **public** recurring product, including across intervals, and it uses the organization's default proration behavior.

### Cited Findings
- Setting `subscription.update_plan`, default On: "Lets customers switch to another product: upgrade, downgrade or move to a different plan." Other settings:
  - Seats (`update_seats`): default On.
  - Units (`update_units`): default Off.
  - Pause (`subscription.pause`): default Off.

  — [Customer Portal settings](https://polar.sh/docs/features/customer-portal/settings)
- Plan change is offered "Only if plan changes are enabled, and only to `public` products". Customers can always cancel at period end or uncancel, update the payment method, and restart a "Trial ended" subscription. Revoke, discounts, trial changes, renewal rescheduling and metadata are merchant-only. — [Manage](https://polar.sh/docs/features/subscriptions/manage)
- The organization default proration applies to portal plan changes. Under `auto`, "Customers can upgrade from the Customer Portal right away, while downgrades wait for renewal." — [Proration](https://polar.sh/docs/features/subscriptions/proration); [Proration guide](https://polar.sh/docs/guides/proration-for-subscription-changes)
- PR #16145: under `auto`, the change-plan modal shows the immediate-billing notice only when the new interval is longer. — [PR #16145](https://github.com/polarsource/polar/pull/16145)
- The portal also has a customer endpoint for subscription updates. — [customer-portal update-subscription](https://polar.sh/docs/api-reference/customer_portal/update-subscription.md) (seen in search results; not fetched)

### Inferences
- Any `public` recurring product in the organization appears as a portal switch target, including the yearly variants. Keep internal or legacy products non-public to restrict targets.
- Portal and API changes cannot use different proration defaults. Only API calls can override per request.

### Gaps
- No documented portal limit on interval switching or product families was found, beyond "public products". Whether the portal blocks a change while a pending update exists is not documented.

## 6. New checkout while a subscription is active

### Takeaway
By default a customer can have only one active subscription per organization, so a checkout for an existing subscriber is rejected (403 "already has an active subscription"). Plan changes are meant to go through the update endpoint or the Customer Portal, not a new checkout.

### Cited Findings
- "By default, a customer can have one active subscription in your organization." To allow more, turn on Settings -> Subscriptions -> "Allow multiple subscriptions" (`subscription_settings.allow_multiple_subscriptions`). — [Subscriptions intro](https://polar.sh/docs/features/subscriptions/introduction); [Multiple subscriptions guide](https://polar.sh/docs/guides/allow-multiple-subscriptions-per-customer)
- The JS SDK defines `AlreadyActiveSubscriptionError` (403): "The checkout is expired, the customer already has an active subscription, or the organization is not ready to accept payments." — [polar-js SDK](https://github.com/polarsource/polar-js) (via search snippet; not verified line-by-line)
- The docs point to Managing subscriptions / `polar subscriptions update` / the MCP `subscriptions_update` tool for changing a subscription. — [Multiple subscriptions guide](https://polar.sh/docs/guides/allow-multiple-subscriptions-per-customer); [Manage](https://polar.sh/docs/features/subscriptions/manage)
- Plan changes through the Customer Portal and `PATCH /v1/subscriptions/{id}` are the documented plan-change paths, for example for discount carry-over. — [PR #16217](https://github.com/polarsource/polar/pull/16217)

### Inferences
- Turning on "Allow multiple subscriptions" to make checkout work for upgrades would leave two concurrent subscriptions with double billing, and the old one would have to be cancelled manually. That is not a plan change. Use PATCH.

### Gaps
- The exact user-facing checkout text ("You have an active plan") was not found in the official docs.

## 7. Known issues, discounts, trials

### Takeaway
Discounts carry over across plan changes, including to products outside the discount's restriction. A "once" discount covers the first cycle after it is applied, which can be a full yearly charge. Trials continue with a recalculated end date. One reported bug involved interval change + `next_period` + `trial_end`.

### Cited Findings
- Discounts on plan changes:
  - "The current discount stays on the new product unless you also send `discount_id: null`."
  - Discount changes apply from the next cycle and don't re-bill the current period.

  — [Manage](https://polar.sh/docs/features/subscriptions/manage)
- Discount restrictions and duration (PR #16217, docs, merged 2 November 2026):
  - A product restriction "is checked only when a discount is redeemed". Once applied, the discount stays through plan changes, "including products outside the restriction".
  - "**Once** covers the first billing cycle after it is applied", so a monthly-to-yearly switch covers the yearly charge.

  — [PR #16217](https://github.com/polarsource/polar/pull/16217)
- Trials on a plan change:
  - The trial continues, with its end recalculated from the new product's trial length.
  - If the new product has no trial, or the trial would already be over, a paid cycle starts on the new product.
  - `trial_end: "now"` ends the trial and charges synchronously. A failed charge leaves the subscription `trialing`.

  — [Manage](https://polar.sh/docs/features/subscriptions/manage); [API ref](https://polar.sh/docs/api-reference/subscriptions/update)
- Issue #15309, "Duplicate cycle order at trial end when product change (interval change, next_period) is combined with trial_end", was found via search: a pending update's cycle end gets overwritten, causing a double charge. The issue URL returned 404 when fetched, so its current status is unknown (possibly deleted, transferred or made private). — [Issue #15309](https://github.com/polarsource/polar/issues/15309) (search snippet only)
- Earlier requests:
  - #4777 asked for separate proration for upgrades and downgrades (now addressed by `auto`).
  - #6369 asked for a proration guide (now exists).

  Both appeared as closed in search results. — [Issue #4777](https://github.com/polarsource/polar/issues/4777); [Issue #6369](https://github.com/polarsource/polar/issues/6369)
- Polar's guidance on choosing a behavior:
  - Use `invoice` "when money should move at the same time as the change", for example to collect upgrade revenue immediately.
  - Use `next_period` for downgrades when you don't want to issue credits.
  - `auto` combines the two, and the docs recommend 2027-01.

  — [Proration guide](https://polar.sh/docs/guides/proration-for-subscription-changes); [PR #16145](https://github.com/polarsource/polar/pull/16145)

### Inferences
- Recommended setup for this app:
  - Upgrades (Starter -> Pro, monthly -> yearly): `invoice`, which is what `auto` does.
  - Downgrades (Pro -> Starter, yearly -> monthly): `next_period`, which is also what `auto` does.

  Either send these explicitly on 2026-10, or set the organization default to `auto` so the Customer Portal behaves the same way. Show a "scheduled change" banner from `pending_update`, and offer "cancel scheduled change" (`pending_update: null`).
- Mixed case, Pro monthly -> Starter yearly: `auto` classifies it as an *upgrade* (longer interval) even though it is a tier downgrade. It is charged immediately and Pro access is lost immediately. Decide whether the app should override this with `next_period`.
- Discount leakage risk: a Starter-only discount follows the customer to Pro, and a "once" discount applies to a full year after a monthly -> yearly switch. Consider sending `discount_id: null` on upgrades where needed.

### Gaps
- No full sweep of open GitHub issues was possible: `gh` was unauthenticated and only web search was used. Community reports beyond those listed were not found.
