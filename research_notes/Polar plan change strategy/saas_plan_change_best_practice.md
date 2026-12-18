# Industry best practice for subscription plan changes (upgrades, downgrades, interval switches) in B2B SaaS billing

Research date: 2026-12-16. Labels used: **[DOC]** means documented platform behavior or default. **[OPINION]** means vendor-blog or practitioner opinion. **[INFERENCE]** means my own reasoning.

## 1. Platform defaults and recommended proration behavior (Stripe, Paddle, Chargebee, Recurly, Lemon Squeezy, Polar)

### Takeaway
Every major platform supports three modes: charge the prorated difference now, defer it to the next invoice, or apply the change at renewal with no proration. The common API default is "apply now, prorate, settle on the next invoice". Where a platform gives direction-specific guidance (Recurly, Stripe customer portal, Polar `auto`), it is always the same: apply upgrades now and schedule downgrades for the end of the period.

### Cited Findings
**Stripe [DOC]**
- `proration_behavior` accepts `create_prorations` (the default), `always_invoice`, and `none`. `create_prorations` creates proration items "only invoiced immediately under certain conditions", so they normally wait for the next invoice. `always_invoice` "calculates the proration, then immediately generates an invoice." — [Stripe Prorations](https://docs.stripe.com/billing/subscriptions/prorations)
- "Negative prorations aren't automatically refunded and positive prorations aren't immediately billed." Downgrade credits become customer-balance credit, not refunds. — [Stripe Prorations](https://docs.stripe.com/billing/subscriptions/prorations)
- Proration is calculated to the second by default. Stripe recommends previewing via create_preview invoice and passing the same `proration_date` on the update so that the preview matches the charge. — [Stripe Prorations](https://docs.stripe.com/billing/subscriptions/prorations)
- Under `billing_mode=classic`, an unpaid invoice can produce a credit for time the customer never paid for. Stripe suggests `proration_behavior=none` when the latest invoice is unpaid. `billing_mode=flexible` credits against the last price actually billed. — [Stripe Prorations](https://docs.stripe.com/billing/subscriptions/prorations)
- Stripe says that "If you're changing a subscription at the end of its billing period, consider using a subscription schedule". This is the documented route for end-of-period downgrades. — [Stripe change price](https://docs.stripe.com/billing/subscriptions/upgrade-downgrade)
- The customer portal's "Manage downgrades" setting can schedule downgrades for the end of the billing period. It applies to changes that match the downgrade conditions (price decrease, shorter interval, quantity decrease) and attaches a subscription schedule. The default is "Update immediately". The portal's proration setting is off by default. When it is on, proration can be invoiced immediately or added to the next invoice. — [Stripe configure portal](https://docs.stripe.com/customer-management/configure-portal)

**Paddle [DOC]**
- `proration_billing_mode` has five values:
  - `prorated_immediately`: calculated now, billed now.
  - `full_immediately`: full amount billed now.
  - `prorated_next_billing_period`: calculated now, billed at renewal.
  - `full_next_billing_period`: full amount billed at renewal.
  - `do_not_bill`: no charge at all.
  Proration is calculated "to the minute." — [Paddle proration](https://developer.paddle.com/concepts/subscriptions/proration)
- `on_payment_failure` defaults to `prevent_change`, so a failed immediate charge blocks the change. Paddle recommends a preview endpoint (`PATCH /subscriptions/{id}/preview`, which returns `immediate_transaction` and `next_transaction`) and says "You should present this to customers if you offer an in-app workflow to upgrade or downgrade." Subscriptions that are `past_due`, or within 30 minutes of the next billing period, can't be changed. — [Paddle upgrade/downgrade](https://developer.paddle.com/build/subscriptions/replace-products-prices-upgrade-downgrade)
- I found no Paddle statement recommending one mode for upgrades and a different one for downgrades. See Gaps.

**Chargebee [DOC, via search summary of API reference]**
- `end_of_term` on update-subscription defaults to false. By default, "changes are applied immediately and the charges (/credits) are prorated and adjusted with the next billing term". With `end_of_term=true`, the change applies at the end of the cycle and "proration will not be done". A site-wide "Prorate credits/charges" toggle can be overridden per change. A newly scheduled change overrides an existing one. — [Chargebee API update subscription](https://apidocs.chargebee.com/docs/api/v2/pcv-1/subscriptions/update-a-subscription); [Chargebee proration docs](https://www.chargebee.com/docs/billing/2.0/subscriptions/proration)

**Recurly [DOC]**
- A change's timeframe can be `now`, `bill_date`, or `term_end`. The API reference says: "Generally, if you're performing an upgrade, you will want the change to occur immediately (now). If you're performing a downgrade, you should set the timeframe to term_end or bill_date". Scheduled changes carry no proration. A second change made before renewal nullifies the first scheduled one. — [Recurly create subscription change](https://docs.recurly.com/recurly-subscriptions/v2021-02-25/reference/create_subscription_change); [Recurly change subscription](https://docs.recurly.com/docs/change-subscription)

**Lemon Squeezy [DOC]**
- Proration is on by default. `invoice_immediately: true` invoices the difference now; a cheaper plan produces a $0 invoice. `disable_prorations: true` means the customer "will just start paying the new price from the next renewal". If both are sent, `disable_prorations` wins. The plan change itself takes effect immediately either way. — [Lemon Squeezy managing subscriptions](https://docs.lemonsqueezy.com/guides/developer-guide/managing-subscriptions); [Lemon Squeezy change plan tutorial](https://docs.lemonsqueezy.com/guides/tutorials/change-subscriber-plan)

**Polar [DOC]**, the platform relevant to this decision
- `proration_behavior` has these values:
  - `invoice`: change now, charge or credit the prorated difference immediately.
  - `prorate`: change now, add the difference to the next invoice. This is the default for new organizations.
  - `next_period`: change at the next cycle with no proration. It is stored in `pending_update`.
  - `auto`: "Upgrades apply now like `invoice`, and downgrades wait for the next cycle like `next_period`". Requires API version 2027-01. The CLI and 2026-10 SDKs don't accept it, but it can be set as the dashboard default.
  - `reset`: preview only.
  — [Polar proration](https://polar.sh/docs/features/subscriptions/proration)
- How `auto` classifies a change:
  - A longer interval counts as an upgrade and a shorter one as a downgrade.
  - With the same interval, a higher or equal price counts as an upgrade.
  - Adding seats is an upgrade and removing seats is a downgrade.
  - During a trial, every change applies immediately.
  — [Polar proration](https://polar.sh/docs/features/subscriptions/proration)
- For `invoice` and `prorate`, "the change only applies if the immediate payment, if any, succeeds". Otherwise the API errors and the subscription is unchanged. If the interval changes, "`prorate` becomes `invoice`". The org default also governs Customer Portal plan changes. A new update replaces a pending one. — [Polar proration](https://polar.sh/docs/features/subscriptions/proration)

### Inferences
- [INFERENCE] Polar's `auto` mode encodes the same rule that Recurly documents and that Stripe's portal "Manage downgrades" option implements: upgrades now, downgrades at renewal. The market is converging on this as the standard rule.
- [INFERENCE] The "prorate" (defer to next invoice) default common to Stripe, Chargebee and Polar grants upgraded access before any money is collected for the upgrade. For Polar specifically, an interval change is auto-promoted to `invoice`, which removes the riskiest case: a large annual difference deferred.

### Gaps
- I did not research Maxio (formerly Chargify) docs. Their default proration behavior is unverified.
- I could not find Paddle guidance that recommends specific modes for upgrades versus downgrades, or how Paddle settles downgrade credits (credit balance or refund).
- The Chargebee findings come from a search-engine summary of the API reference, not a direct page fetch.
- I could not fetch Polar's internal design doc on prorations (handbook.polar.sh); it redirects to a private Linear doc.

## 2. Monthly to yearly and yearly to monthly switches

### Takeaway
Practitioners and platforms treat monthly to yearly as an upgrade: apply it now, credit the unused monthly time, and charge the annual price immediately. Yearly to monthly is treated as a downgrade and deferred to the end of the annual term. Mid-term refunds of annual prepayments are uncommon outside a short correction window.

### Cited Findings
- [DOC] Stripe: "switching a customer from a monthly subscription to a yearly subscription moves the billing date to the date of the switch". A reset billing cycle anchor triggers an immediate payment attempt. If that payment fails, the change still succeeds and the subscription goes `past_due`, unless pending updates are used. — [Stripe change price](https://docs.stripe.com/billing/subscriptions/upgrade-downgrade)
- [DOC] Paddle only allows `prorated_immediately`, `full_immediately`, or `do_not_bill` for billing-frequency changes; deferral is not an option. All recurring items must share one interval. — [Paddle upgrade/downgrade](https://developer.paddle.com/build/subscriptions/replace-products-prices-upgrade-downgrade)
- [DOC] Polar: an interval change turns `prorate` into `invoice`. Under `auto`, a longer interval is an upgrade (applied now) and a shorter one is a downgrade (scheduled). — [Polar proration](https://polar.sh/docs/features/subscriptions/proration)
- [OPINION] Stigg says to treat monthly to annual as an upgrade with immediate proration, and annual to monthly as a downgrade scheduled at period end or credited if you use the immediate model. It also says to store billing-period changes as their own schedule type. — [Stigg Part 2 (2023)](https://www.stigg.io/blog-posts/the-only-guide-youll-ever-need-to-implement-upgrade-downgrade-flows-part-2)
- [OPINION] Lago's example: a $100/month plan switched to $1,000/year in month 4 gives an $800 credit and a $200 net charge. Lago says to credit at the rate actually paid, not the new discounted rate, and to recognize the annual charge over 12 months. — [Lago blog (2026)](https://getlago.com/blog/proration-saas-billing)
- [OPINION/vendor policies] For yearly to monthly:
  - Pipedrive switches only at the end of the annual term. — [Pipedrive](https://support.pipedrive.com/en/article/what-is-the-difference-between-annual-and-monthly-billing-in-pipedrive?category=billing)
  - Maze does not allow a mid-term switch and does not refund unused service. — [Maze](https://help.maze.co/articles/9765914126-can-i-switch-between-annual-and-monthly-billing)
  - Checkoutpage refunds annual minus one month if the request comes within 7 days, and otherwise defers. — [Checkoutpage](https://checkoutpage.com/help/articles/changing-your-yearly-plan-to-monthly)
  - SaaStr notes that most vendors decline annual refunds. — [SaaStr](https://www.saastr.com/good-refund-policy-saas-product)

### Inferences
- [INFERENCE] Monthly to yearly done immediately with credit and charge is safe, and it is the only option some platforms (Paddle) allow. The amount is large, so a payment-gated change (Polar `invoice`, Stripe `pending_if_incomplete`) matters most here.
- [INFERENCE] Yearly to monthly done immediately would require a large credit or refund of prepaid annual revenue. That hurts revenue retention and invites abuse (buy annual at a discount, then switch). Deferring to term end is the norm.
- [INFERENCE] A short "accidental annual purchase" refund window, handled by support, is a common safety valve.

### Gaps
- I found no quantitative study comparing immediate and deferred interval switches.

## 3. Immediate charge versus deferred charge on upgrades, and deferred versus immediate downgrades

### Takeaway
The consensus is to apply upgrades immediately, and the safer practice is to charge immediately and gate the access change on successful payment. Most leading SaaS companies prorate upgrades immediately. For downgrades, a slight majority defer to period end; the minority (Slack, Notion) downgrade immediately with credits. Deferring the upgrade charge ("prorate") gives access before payment and pushes failure risk into the renewal invoice.

### Cited Findings
- [OPINION/survey] Stigg's review of 40 top SaaS companies (2023) found that "the vast majority" prorate upgrades immediately, citing Zoom and Productboard. Loom is the exception, with an end-of-period true-up. A "slight majority" (Zoom, Trello, GitHub) schedule downgrades at period end, while Slack and Notion downgrade immediately with credit. Stigg calls immediate credit "less favorable to the business". The methodology is not published and Stigg is a vendor. — [Stigg Part 1](https://www.stigg.io/blog-posts/weve-tested-the-top-40-saas-companies-this-is-how-they-handle-upgrades-downgrades-part-1)
- [OPINION] Stigg's rule of thumb is to "schedule for later the downgrades and perform the upgrades immediately". If a customer adds seats above a scheduled downgrade target, cancel the pending downgrade and charge the prorated difference now. — [Stigg Part 2](https://www.stigg.io/blog-posts/the-only-guide-youll-ever-need-to-implement-upgrade-downgrade-flows-part-2)
- [OPINION] Lago: "Downgrades, by contrast, typically take effect at the end of the current billing period". It offers immediate downgrade with a credit note as an option on request. — [Lago](https://getlago.com/blog/proration-saas-billing)
- [DOC] Stripe: by default, "Stripe applies updates regardless of whether payment on the new invoice succeeds. If payment fails, rolling back the updates is a manual process." `payment_behavior=pending_if_incomplete` with `always_invoice` makes "changes normally only apply if payment on the resulting invoice succeeds". A pending update expires after 23 hours, or at period or trial end if that comes sooner. — [Stripe pending updates](https://docs.stripe.com/billing/subscriptions/pending-updates)
- [DOC] Stripe recommends combining `always_invoice` with pending updates "so the subscription doesn't update unless payment succeeds on the new invoice". — [Stripe change price](https://docs.stripe.com/billing/subscriptions/upgrade-downgrade)
- [DOC] Paddle's `on_payment_failure` defaults to `prevent_change`. Polar's `invoice` and `prorate` apply only if any immediate payment succeeds. — [Paddle](https://developer.paddle.com/build/subscriptions/replace-products-prices-upgrade-downgrade); [Polar](https://polar.sh/docs/features/subscriptions/proration)
- [DOC] Recurly guidance is upgrades `now`, downgrades `term_end` or `bill_date`. — [Recurly](https://docs.recurly.com/recurly-subscriptions/v2021-02-25/reference/create_subscription_change)
- [OPINION] On chargebacks: friendly fraud, often caused by forgetfulness, is the leading cause of subscription chargebacks. Not alerting subscribers before a charge is a listed risk factor. — [Chargebacks911 subscription chargebacks](https://chargebacks911.com/subscription-chargeback-management/); [Chargeback Gurus](https://www.chargebackgurus.com/blog/what-causes-subscription-chargebacks)
- [DOC/OPINION, accounting] Under ASC 606, an upgrade that adds distinct services at standalone selling price may be treated as a separate contract. Otherwise it is a modification accounted for prospectively or by cumulative catch-up, so every change needs assessment. Proration is a billing mechanic, not an ASC 606 concept. — [Deloitte DART 9.2](https://dart.deloitte.com/USDART/home/codification/revenue/asc606-10/roadmap-revenue-recognition/chapter-9-contract-modifications/9-2-types-contract-modifications); [Stripe ASC 606 modifications](https://stripe.com/ie/resources/more/contract-modifications-under-asc-606-what-they-are-and-how-to-handle-them); [Zuora guide](https://www.zuora.com/guides/saas-accounting-standard)

### Inferences (trade-offs per option for the decision)
- [INFERENCE] **"invoice" (charge prorated difference now):**
  - Lowest revenue leakage. With payment gating (as Polar has), there is no access-before-payment risk.
  - The customer sees an immediate, explainable charge.
  - Drawbacks: a small surprise-charge or chargeback risk if there is no preview, and an extra small invoice per change.
  - Downgrades under this mode issue immediate credits, which reduces revenue (the Slack/Notion model).
- [INFERENCE] **"prorate" (defer to next invoice):**
  - Lowest friction at the moment of upgrade.
  - Access is granted before payment, and a failed next renewal now carries both the regular charge and the upgrade.
  - Larger and more confusing renewal invoices increase support load and dispute risk.
  - Downgrades credit the next invoice, so revenue is still given back.
  - Polar auto-promotes interval changes to `invoice`, which limits the damage.
- [INFERENCE] **"next_period" (everything at renewal):**
  - Simplest accounting, with no proration lines.
  - Upgrades are delayed, so a customer who wants more seats now has to wait. That suppresses expansion revenue and creates support tickets ("I paid / want it now").
  - Good for downgrades. Bad for upgrades.
- [INFERENCE] **Platform auto rule (upgrades = invoice, downgrades = next_period):**
  - Matches Recurly guidance, the Stripe portal option, the Stigg survey majority and Polar's `auto`.
  - Expansion is captured immediately with payment gating, and paid-for access is honored on downgrade, so no refund or credit is given back.
  - Downsides: Polar requires API 2027-01, and the CLI and 2026-10 SDK don't support it yet. You also need UI for a pending downgrade.
- [INFERENCE] **Self-service portal only:**
  - Least engineering effort.
  - Behavior follows the org default, so the timing trade-offs are the same.
  - Less control over in-app limit checks (seats, active jobs) before a downgrade, and the UX is less integrated.

### Gaps
- I found no published quantitative data (2023–2026) on upgrade conversion, churn, or support-ticket volume broken down by proration mode. The Stigg survey gives only qualitative proportions.
- I found no data on chargeback rates from proration charges specifically.

## 4. Downgrading when usage exceeds the lower plan's limits (seats, active jobs)

### Takeaway
There is no single standard. The documented patterns are: block the downgrade until usage fits, let the owner choose what to deactivate, or allow the downgrade and then apply a dated grace period that freezes new over-limit actions without deleting data. Auto-upgrading back is a rarer pattern. Sources agree on warning before the change, showing what is over the limit, and never deleting data automatically.

### Cited Findings
- [DOC, vendor help] monday.com: "you must already have the same number of active seats or fewer than the target size" before reducing seats, which is a block pattern. Separately, when an account exceeds its seats, monday.com runs a 5-day countdown with three warning emails before auto-upgrading. — [monday.com downgrading](https://support.monday.com/hc/en-us/articles/360021617799-Downgrading-your-plan); [monday.com auto-upgrade](https://support.monday.com/hc/en-us/articles/360016123760-How-to-manage-an-auto-upgrade)
- [OPINION/vendor terms] Verdikt gives a 14-day grace period with notification, after which new sessions may be restricted. — [Verdikt terms](https://getverdikt.com/terms)
- [OPINION] A multi-tenant entitlement design guide models over-limit as a state. During grace, new expansion is blocked while reads and export stay available. Data is never deleted as a side effect of a downgrade. — [developers.dev](https://www.developers.dev/tech-talk/plan-entitlement-enforcement-in-multi-tenant-saas-a-solution-architect-s-design-for-safe-billing-changes.html)
- [OPINION, open-source examples] Two projects follow the same pattern: warn before the downgrade with the count over the limit, freeze new activity until compliant, and keep the team page reachable so the owner can choose whom to remove. One uses a 7-day grace with the date and affected members shown. — [shadetree #579](https://github.com/ryaan-anthony/shadetree/issues/579); [sf-mono #7936](https://github.com/ValOvinnikov/sf-mono/issues/7936)
- [OPINION] Stigg Part 2 does not cover this case directly. Its implied practice is to check usage against the target plan's limits when the downgrade is requested and again when it takes effect. — [Stigg Part 2](https://www.stigg.io/blog-posts/the-only-guide-youll-ever-need-to-implement-upgrade-downgrade-flows-part-2)

### Inferences
- [INFERENCE] A scheduled (next_period) downgrade gives the customer the rest of the paid period to get under the limits. That makes "warn at request, re-check at effective date, then soft-lock new over-limit actions" a natural fit. An immediate downgrade forces a block or forced-selection decision at click time.
- [INFERENCE] For seats and active jobs, the least destructive pattern is a soft limit: keep existing items, block creating new ones over the limit, and let the owner choose what to archive. This avoids data loss and support escalations.

### Gaps
- Grace-period length varies (5, 7, 14 days) and no source gives evidence for an optimal value.
- I did not verify the large vendors' (Slack, GitHub, Notion) current over-limit downgrade behavior from primary pages.

## 5. UX best practice (preview, communicating scheduled changes, cancelling a pending downgrade) and evidence on conversion, churn and support

### Takeaway
Platforms explicitly recommend showing a proration preview before confirming. Practitioners recommend clearly showing scheduled changes, with an effective date, and making a pending downgrade cancellable. Hard data linking proration choices to conversion, churn or support volume was not found.

### Cited Findings
- [DOC] Stripe says to use the preview invoice "to confirm the changes with the customer before modifying the subscription" and to pin `proration_date` so the amounts don't drift. — [Stripe Prorations](https://docs.stripe.com/billing/subscriptions/prorations)
- [DOC] Paddle says to present the preview (`immediate_transaction`, `next_transaction`) "if you offer an in-app workflow to upgrade or downgrade." — [Paddle](https://developer.paddle.com/build/subscriptions/replace-products-prices-upgrade-downgrade)
- [DOC] Polar stores scheduled changes in `pending_update`, and "A new update always replaces a pending one". The docs reference a "Clear a scheduled change" flow. — [Polar proration](https://polar.sh/docs/features/subscriptions/proration)
- [DOC] Chargebee and Recurly both keep only one scheduled change; a new one overrides or nullifies the previous one. — [Chargebee API](https://apidocs.chargebee.com/docs/api/v2/pcv-1/subscriptions/update-a-subscription); [Recurly](https://docs.recurly.com/docs/change-subscription)
- [OPINION] Stigg says scheduled downgrades should be visible in self-service components with the effective date and target plan, current entitlements should stay visible until then, and customers should be able to cancel a pending downgrade. Most companies allow one pending change at a time (Postman is an exception). — [Stigg Part 1](https://www.stigg.io/blog-posts/weve-tested-the-top-40-saas-companies-this-is-how-they-handle-upgrades-downgrades-part-1); [Stigg Part 2](https://www.stigg.io/blog-posts/the-only-guide-youll-ever-need-to-implement-upgrade-downgrade-flows-part-2)
- [OPINION] Lago says incorrect proration "erodes customer trust" and creates reconciliation problems, and it estimates 2–4 extra engineering months to build accounting-grade proration in-house. This is a vendor claim. — [Lago](https://getlago.com/blog/proration-saas-billing)
- [OPINION] Stigg says Airtable's practice of letting trials finish before charging may seem fairer but "gives users more time to cancel". This is qualitative only. — [Stigg Part 1](https://www.stigg.io/blog-posts/weve-tested-the-top-40-saas-companies-this-is-how-they-handle-upgrades-downgrades-part-1)
- [OPINION] To reduce chargebacks, alert customers before charges and use a clear billing descriptor. — [Chargebacks911](https://chargebacks911.com/subscription-chargeback-management/); [GoCardless](https://gocardless.com/en-us/guides/posts/a-guide-to-subscription-chargebacks)

### Inferences
- [INFERENCE] A minimal UX checklist built from the above:
  1. A preview modal showing the amount charged now, the next invoice amount and the effective date.
  2. An explicit "changes on <date>" banner for a scheduled downgrade, with a Cancel button.
  3. A warning about over-limit usage before a downgrade is confirmed.
  4. Receipts or emails for immediate charges.
- [INFERENCE] Because Polar, Chargebee and Recurly all keep only one pending change, the UI should warn that a new change replaces the scheduled one.

### Gaps
- I found no ProfitWell/Paddle, OpenView, Kyle Poyar, Baremetrics or Chargebee/Recurly research report (2023–2026) with quantitative data on how proration and effective-date choices affect upgrade conversion, downgrade-to-churn rates or support burden. Searches returned only vendor how-to content. Any claimed numbers on this should be treated as unsupported.
