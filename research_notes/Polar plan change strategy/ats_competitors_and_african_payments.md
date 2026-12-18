# ATS competitor plan-change practices and African (Nigerian) SMB payment realities

Research date: 2026-12-16. Article dates are noted where the source shows one. Many vendor help pages carry no visible date.

## Q1. How do ATS/recruiting SaaS vendors handle upgrades, downgrades and monthly/yearly switches?

### Takeaway
No single industry norm exists, but a clear majority pattern shows up. **Upgrades take effect immediately with a prorated charge** (Workable, Recruitee, Manatal, Homerun, Zoho). **Downgrades are deferred to the end of the term, or blocked until expiry, with no cash refund** (Workable, Homerun, Recruiterflow). Recruitee is the exception: it lets customers downgrade or switch cycle at any time and **credits** the prorated difference against future invoices rather than refunding it. Nobody found offers cash refunds on downgrades.

### Cited Findings
**Workable** ("Managing plan & package transitions", no date shown)
- Upgrades, including Standard monthly to annual and moves to a higher tier or adding a package, are handled automatically with prorated billing. No cancellation is needed. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119)
- Monthly to annual: the current subscription is cancelled and a new one created, and the value of the unused days is deducted from the annual price. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119)
- Annual to monthly counts as a downgrade. Moving to a lower tier is **not possible while the subscription is active**. The account must first expire or drop to Free (cancel the renewal, or cancel immediately), and then the customer buys the lower plan. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119)
- Removing a paid package mid-term is not possible. The customer cancels the renewal and repurchases after expiry, and "all jobs are archived during this transition and must be unarchived manually." — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119)
- "Refunds are not possible for early cancellations/downgrades." Workable advises cancelling just before renewal. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119); [Workable best practices](https://help.workable.com/hc/en-us/articles/43247390781847-Best-practices-Preparing-to-downgrade-or-cancel-your-plan)
- What happens to features above the lower plan's limits:
  - Existing custom fields and workflows stay usable, but new ones can't be created.
  - Custom permission sets become read-only.
  - Referrals portal access is deactivated.
  - Scheduled reports are disabled.
  - On Free, all jobs are unpublished and archived, candidates go read-only, and data is "locked, not lost" and still available via API. Candidates are auto-archived after 45 days.
  - Sources: [Workable](https://help.workable.com/hc/en-us/articles/16026942676119); [Workable best practices](https://help.workable.com/hc/en-us/articles/43247390781847-Best-practices-Preparing-to-downgrade-or-cancel-your-plan)
- Customers on manual invoicing must contact support or their account manager for any transition. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119)

**Recruitee** ("How we calculate your payment when you change your subscription", no date shown)
- Upgrade: the customer pays (new price − old price) × (days left ÷ billing period), **immediately**. — [Recruitee](https://support.recruitee.com/en/articles/1066296-how-we-calculate-your-payment-when-you-change-your-subscription)
- Downgrade: the prorated difference is **credited to the next invoice(s)**, not refunded. — [Recruitee](https://support.recruitee.com/en/articles/1066296-how-we-calculate-your-payment-when-you-change-your-subscription)
- Monthly and yearly switches are allowed **at any time**. A new billing period starts on the date of the change, and unused time becomes account credit. — [Recruitee](https://support.recruitee.com/en/articles/1066296-how-we-calculate-your-payment-when-you-change-your-subscription)
- Self-serve ("web offer") customers can upgrade or downgrade plan or job slots at any time. Manual subscriptions go through support. — [Recruitee search snippet](https://support.recruitee.com/articles/1066273); the full article returned a 404 when fetched.

**Manatal** ("Manage Subscription", no date shown)
- Upgrade: no extra fee. The customer pays the per-seat difference prorated to the current cycle, and the new plan is "activated immediately." — [Manatal](https://support.manatal.com/docs/unsubscribe)
- A billing term change is "activated immediately." The proration rule for a term change is not stated. — [Manatal](https://support.manatal.com/docs/unsubscribe)
- Removed seats are credited, prorated, to the next cycle, with no cash refund. Seats can't be reduced below the number of users, so users must be deleted first. — [Manatal](https://support.manatal.com/docs/unsubscribe)
- Upgrades and seat additions are "automatically charged" to the account. Cancellation takes effect at the end of the cycle. Customers can pause for 1–3 months, once every 3 months, with no charges during the pause. — [Manatal](https://support.manatal.com/docs/unsubscribe)

**Homerun** ("How does Homerun's pricing work", dated 2026-09-20)
- All plans carry a 12-month commitment, paid upfront or in monthly instalments. — [Homerun](https://help.homerun.co/en/articles/7128425-how-does-homerun-s-pricing-work)
- Upgrades take effect immediately. Downgrades are **scheduled** and start after the current contract ends. Cancellation needs at least one month's notice, and yearly customers get reminder emails 60 and 45 days before renewal. — [Homerun](https://help.homerun.co/en/articles/7128425-how-does-homerun-s-pricing-work)

**Zoho Recruit** ("Managing subscription plans", no date shown)
- The plan upgrades once payment succeeds. Customers can downgrade "at any time." Configurations for features the lower plan lacks are kept for **15 days**, then deleted. — [Zoho Recruit](https://help.zoho.com/portal/en/kb/recruit/zoho-recruit-fundamentals/zoho-recruit-editions/articles/managing-subscription-plans)
- Deactivating a user does not cancel the licence, and the licence is still billed. — [Zoho Recruit](https://help.zoho.com/portal/en/kb/recruit/zoho-recruit-fundamentals/zoho-recruit-editions/articles/managing-subscription-plans)
- Zoho One, a sibling product, says customers cannot convert yearly to monthly themselves. This is not confirmed for Recruit. — [Zoho One](https://help.zoho.com/portal/en/kb/one/admin-guide/managing-zoho-one-subscription/articles/convert-your-yearly-subscription-into-a-monthly-subscription)

**Recruiterflow** (adjacent recruiting CRM, from a search snippet)
- Downgrades take effect at the end of the current billing cycle, and the lower rate applies from the next renewal. — [Recruiterflow](https://help.recruiterflow.com/en/articles/14685860)

**Breezy HR** (third-party source only, unverified)
- A third-party cancellation guide says "Change Plan" under Subscriptions & Billing moves the account to the free Bootstrap plan, with access to candidate data from the last 30 days. It also says only Company Admins can manage billing. — [subger.com (third-party)](https://subger.com/en/us/cancel/breezy-hr-ats)

**Non-ATS context:** the same end-of-period downgrade pattern is common in general B2B SaaS. For example, Clockify applies annual-to-monthly switches at period end, monday.com applies downgrades at the next cycle, and Zendesk allows downgrades only at renewal. — [Clockify](https://clockify.me/help/getting-started/getting-started-as-admin-and-workspace-owner/manage-subscription-billing-for-your-workspace); [monday.com](https://support.monday.com/hc/en-us/articles/360021617799-Downgrading-your-plan)

### Inferences
- The dominant pattern for upgrades is "charge prorated amount now, apply immediately." The dominant pattern for downgrades and annual-to-monthly is "defer to renewal, no refund." Recruitee is the main outlier, with immediate change plus account credit.
- Vendors that handle over-limit resources tend to **freeze rather than delete**: read-only, can't-create-new, archive jobs, and a grace window (Zoho 15 days, Workable 45 days before candidates auto-archive). This is the practice that comparable products show.
- Workable's need to archive jobs and have the customer unarchive them by hand is a friction point a newer product could avoid.

### Gaps
- No official help-center content was found for **Teamtailor, Breezy HR, JazzHR, Freshteam, BambooHR (ATS) or Pinpoint**. Several of these, including Teamtailor and Pinpoint, are largely sales-led or annual-contract products, so they may not publish self-serve rules. Freshteam was sunset by Freshworks in earlier years, but this was not re-verified here.
- Manatal's downgrade timing and its proration of term changes are not documented in the fetched page.
- Proration figures for Workable downgrades: none, because downgrades are blocked mid-term.

## Q2. Are yearly-to-monthly switches typically allowed mid-term?

### Takeaway
Usually not. Workable treats annual-to-monthly as a downgrade that is possible only after expiry, and Homerun's 12-month commitment means downgrades wait for contract end. Zoho One requires going through support. Recruitee is the documented exception: it allows the switch any time, with unused time converted to account credit. Manatal says a term change is "activated immediately" but doesn't say whether that includes annual to monthly.

### Cited Findings
- Workable: annual to monthly is a downgrade and is not possible while the subscription is active. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119)
- Homerun: downgrades start after the current 12-month contract ends. — [Homerun](https://help.homerun.co/en/articles/7128425-how-does-homerun-s-pricing-work)
- Recruitee: monthly and yearly switches are allowed at any time, a new period starts on the change date, and unused time becomes credit. — [Recruitee](https://support.recruitee.com/en/articles/1066296-how-we-calculate-your-payment-when-you-change-your-subscription)
- Zoho One: customers cannot self-convert yearly to monthly. — [Zoho One](https://help.zoho.com/portal/en/kb/one/admin-guide/managing-zoho-one-subscription/articles/convert-your-yearly-subscription-into-a-monthly-subscription)
- Clockify (non-ATS): annual to monthly takes effect at the end of the current period. — [Clockify](https://clockify.me/help/getting-started/getting-started-as-admin-and-workspace-owner/manage-subscription-billing-for-your-workspace)

### Inferences
- Scheduling annual-to-monthly for renewal matches the majority practice and avoids refunds. Monthly-to-annual is commonly treated as an upgrade, applied immediately with unused monthly days credited (Workable).

### Gaps
- Manatal's handling of annual to monthly specifically is unknown.

## Q3. Payment realities for Nigerian and African SMBs paying USD SaaS by card

### Takeaway
Naira-card international limits are **set per bank, not by a single CBN cap**. They were slashed or suspended in 2022–2023, partly restored in July 2025, and raised substantially through 2026 (for example, GTBank at $40,000 per quarter by September 2026). Limits still vary widely between banks, and earlier periods showed they can be cut abruptly. Virtual dollar cards, the common workaround, were repeatedly shut down in 2022–2023 over chargeback concerns with Mastercard. No reliable, published Nigeria-specific SaaS decline rate was found.

### Cited Findings
**Limits and policy timeline**
- 2022: banks cut naira-card dollar limits. Zenith suspended international use and cut web transaction limits from $100 to $20 a month. — [TechCabal, 2022-03-11](https://techcabal.com/2022/03/11/nigerian-banks-cut-dollar-spending-limit/)
- July 2025: GTBank and UBA resumed international transactions on naira cards with low limits. GTBank's was $1,000 per quarter, and Wema's was $500 a month. — [Nairametrics, 2025-07-04](https://nairametrics.com/2025/07/04/gtb-uba-resume-international-transactions-on-naira-cards-with-varying-spending-limits)
- September 2026 limits — [Legit.ng, 2026-09-07](https://legit.ng/1729441-gtco-firstbank-zenith-bank-raise-dollar-spending-limits-naira-cards-fx-improves.html):

  | Bank | Naira-card international limit | Notes |
  |---|---|---|
  | GTBank | $40,000 per quarter | Up from $20,000 in August 2026 and $6,000 in May 2026 |
  | FirstBank | $10,000 per quarter | Covers POS and online combined |
  | Zenith | $50,000 per year | |
  | UBA | $10,000 online | World USD card |
  | Stanbic IBTC | $8,000 per quarter | |

- Conflicting report: another article says Stanbic IBTC caps naira debit cards at $100 a month. The date is unclear, and it is likely older. — [Legit.ng](https://www.legit.ng/business-economy/money/1724047-nigerian-banks-increase-international-card-spending-limits/)
- The CBN's card guidelines (2014) do not set a universal FX cap, and none was found in recent circulars. Limits are bank-set "in line with prevailing market conditions." — [CBN guidelines PDF](https://www.CBN.gov.ng/Out/2014/BPSD/Approved%20Guidelines%20for%20Card%20Issuance%20and%20Usage%20in%20Nigeria%20.pdf); [Legit.ng](https://www.legit.ng/business-economy/money/1724047-nigerian-banks-increase-international-card-spending-limits/)

**CBN authentication rule**
- CBN circular dated 2025-12-18 mandates multi-factor authentication for withdrawals and online transactions on **foreign-issued** cards above $200 a day, $500 a week or $1,000 a month. This covers inbound spending in Nigeria by foreign cards, not Nigerian cards paying abroad. — [Nairametrics, 2025-12-20](https://nairametrics.com/2025/12/20/cbn-mandates-multi-factor-authentication-for-foreign-card-spending-above-200-daily)

**Virtual dollar cards**
- In July 2022, Flutterwave (Barter), Eversend and other fintechs suspended virtual dollar cards. Many Nigerian businesses relied on them for AWS and ads because naira cards didn't work. — [TechCabal, 2022-07-16](https://techcabal.com/2022/07/16/flutterwave-eversend-fintech-african-startups-shut-down-virtual-card-service/); [TechCrunch, 2022-07-18](https://techcrunch.com/2022/07/18/african-fintechs-halt-virtual-dollar-cards-after-union54-chargeback-fraud-surge)
- In April 2023, most Nigerian virtual card issuers deactivated their services again, citing Mastercard's concern over the frequency of chargebacks in Nigeria. — [TechCabal, 2023-05-10](https://techcabal.com/2023/05/10/chargebacks-and-virtual-cards-in-nigeria/)

**3-D Secure and recurring charges**
- Stripe: if a subscription payment fails because 3DS authentication is required, it is **not automatically retried** under the normal retry settings. — [Stripe support](https://support.stripe.com/questions/subscription-retries-for-failed-3d-secure-authorizations)
- Paystack status pages show repeated 3DS failure incidents, but for **South African** issuers (Capitec, FNB, 2023–2025). No Nigeria-specific incident was found. — [Paystack status](https://status.paystack.com/incidents/1z2rphkp9tls); [Paystack status](https://status.paystack.com/incidents/p2my57k5bzr3)
- Paystack businesses must request enablement to accept international cards. — [Paystack support](https://support.paystack.com/hc/en-us/articles/360018678999)

**Failure rate data (general, not Nigeria-specific)**
- Paddle: card payments have more than twice the share of failed payments of PayPal or wire, and lack of funds causes about 19–26% of failed card payments. — [Paddle](https://www.paddle.com/blog/international-payment-failure-reasons)
- An unverified community post (Indie Hackers, about September 2026) claims international SaaS subscriptions "frequently fail" for Nigerian users, often silently, because of bank FX caps. It is anecdotal. — [Indie Hackers](https://www.indiehackers.com/post/its-not-your-nigerian-customers-ghosting-you-it-s-your-checkout-4aaae911c8)

### Inferences
- An immediate, unscheduled mid-cycle charge, such as a prorated upgrade, has two extra failure modes for a Nigerian card. It can push a customer over a **per-period bank cap**: quarterly or monthly caps of $500 to $10,000 at some banks. It can also trigger an issuer **3DS/OTP challenge** that an off-session charge cannot complete, and Stripe doesn't auto-retry 3DS-required failures. A charge at renewal is predictable and can be budgeted for.
- Charging an upgrade **on-session**, while the customer is present and can complete 3DS, is likely safer than an off-session prorated charge. This is an inference, not measured.
- Policy volatility from 2022 to 2026 (suspensions, then sharp raises) means a card that works today may fail at a later renewal, so dunning and retry flows and clear "payment failed" UX matter.

### Gaps
- **No authoritative Nigeria or Africa SaaS card decline or involuntary-churn rate was found** from Paystack, Flutterwave, Stripe, Visa or Mastercard reports.
- No source confirms whether Nigerian issuers routinely challenge merchant-initiated recurring charges with 3DS.
- Per-transaction limits for online card spending are unclear for most banks. Reports mix POS, ATM and online caps.

## Q4. What do B2B buyers in this segment prefer: predictable billing, no surprise charges, invoices?

### Takeaway
No direct survey of African SMB SaaS buyers' billing preferences was found. Only indirect evidence exists: vendors handle manual or invoice-billed customers separately, and some offer pauses and renewal reminders.

### Cited Findings
- Workable and Recruitee both route **manual-invoicing** customers to support or an account manager for plan changes, showing that invoice-billed B2B customers are a distinct segment. — [Workable](https://help.workable.com/hc/en-us/articles/16026942676119); [Recruitee](https://support.recruitee.com/en/articles/1066296-how-we-calculate-your-payment-when-you-change-your-subscription)
- Homerun sends renewal reminders 60 and 45 days before a yearly renewal, which favours predictability. — [Homerun](https://help.homerun.co/en/articles/7128425-how-does-homerun-s-pricing-work)
- Manatal offers subscription pauses of 1–3 months with no charges, which suits seasonal hiring. — [Manatal](https://support.manatal.com/docs/unsubscribe)

### Inferences
- Given bank FX caps and their history of abrupt changes, Nigerian SMBs plausibly value predictable charge dates and amounts. This is not directly evidenced.

### Gaps
- No survey or report on Nigerian or African B2B SaaS buyer preferences (predictable billing, aversion to mid-cycle charges, invoice needs) was found.
