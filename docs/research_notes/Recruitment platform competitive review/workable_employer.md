# Workable (workable.com): how the employer and recruiter product works, a benchmark for Marthire

Research date: 14 December 2026. Scope: the employer and recruiter side only, with a short note on what candidates get. I used public pages only: no trial sign-up, no log-in, no forms submitted.

**Evidence labels used throughout**
- **Verified**: I saw it myself on a public workable.com page rendered in Chrome with Playwright, or in a screenshot saved below.
- **Reported**: Workable's own docs describe it (help centre, developer docs, blog, resources site). Some help pages were rendered in full with Playwright. Others were read through a fetch tool that returns a summary. Where the only evidence was a search-result snippet, the claim is marked "(snippet)" and should be treated as lower confidence.
- **Third-party**: G2 or Capterra, used only to back up UX observations.
- **Assumption**: my own inference. These appear only in the Inferences sections.

**Screenshots saved** to `docs/research_notes/Recruitment platform competitive review/screens/`:
- `workable-home.png`, `workable-pricing.png`, `workable-features.png`, `workable-workable-ai.png`, `workable-security.png`, `workable-customers.png`, `workable-about.png`, `workable-developers.png`: full-page captures, 14 Dec 2026.
- `workable-pricing-1_20.png`: the plan cards with the 1–20 employee bracket selected. It shows which features are greyed out on each plan.
- Note: the marketing pages show product UI only as illustrations. No logged-in app screens are publicly available.

---

## 1. Organization sign-up, free trial, onboarding, workspace setup, multiple companies, careers page

### Takeaway
Sign-up is self-serve with a business email and gives a 15-day trial of the Enterprise feature set. The trial has one active job and no Agent, and Workable reviews the account before the trial is fully usable. Each Workable "account" is one company with its own users, settings and subscription. Multi-brand groups run separate accounts and switch between them under one login. Each account gets one hosted careers page at apply.workable.com/[subdomain].

### Cited Findings
- **Verified**: Pricing and features pages: "Explore our full platform with a 15-day free trial. No credit card required." The pricing page also says the "Free trial does not include Workable Agent" and "Ready to buy? Start a trial to purchase in your account." — [Pricing](https://www.workable.com/pricing)
- **Verified**: The trial is described as giving the "Complete feature set of the Enterprise plan" — [Pricing](https://www.workable.com/pricing)
- **Reported**: Trial details:
  - 15 days, covering Recruiting and HR features of the Enterprise plan.
  - Only one active job at a time. Unpublishing does not free the slot; the job must be archived.
  - Premium-tool limits: 500 video interview invitations, 500 assessment invitations, 100 SMS conversations and 75 "Search with AI" credits.
  - Workable reviews trial accounts. Until approval some features, such as emailing candidates, may be restricted.
  - Free Indeed and LinkedIn visibility is for paid customers only.
  - Full data export is paid-only.
  - Sign-up needs a business email address.
  - If the trial expires without purchase, the account moves to a "Free Plan" after 30 days and all jobs are archived. Extensions are available on request. — [Help: free trial](https://help.workable.com/hc/en-us/articles/115011942927)
- **Reported (snippet)**: The Free plan is a holding tier only. It costs nothing, but you cannot post jobs or interact with candidates — [Help search result](https://help.workable.com/hc/en-us/articles/115011955988)
- **Third-party, conflicting**: Some review sites say there is "no free plan" and a "14-day" trial ([Motley Fool](https://fool.com/the-ascent/small-business/applicant-tracking/workable-review/)). Workable's own pages say 15 days, which is current.
- **Reported**: Multiple companies:
  - Each company account has "its own users, configuration, permissions, and billing setup", and "Each company requires its own subscription to a Workable plan".
  - One login can access several accounts through the user menu's "Switch company". "Add a Company" creates a new trial account linked to that login.
  - Candidates can be copied between companies. The copy is a new profile, and timeline history does not carry over.
  - Integrations are configured per company account. — [Help: Using Workable with multiple companies](https://help.workable.com/hc/en-us/articles/115011888747)
- **Verified**: Within one account, the structure features are:
  - "Department hierarchy: Organize jobs and tools by department to match company structure"
  - "Multi-entity support" and "Multi-currency support" (HR side) — [Features](https://www.workable.com/features); [Pricing](https://www.workable.com/pricing)
- **Verified**: Careers page builder: "Create a branded, mobile-friendly careers page with built-in search, filtering, and auto-fill applications without coding skills. Brand with custom layout, brand colors, fonts and media." A "Jobs widget" embeds an auto-updating job list on your own site — [Features](https://www.workable.com/features). The homepage calls it a "drag-and-drop editor" — [Home](https://www.workable.com/)
- **Reported (snippet)**: Careers sites live at apply.workable.com/[subdomain] — [Help search result](https://help.workable.com/hc/en-us/articles/19540314073111)
- **Verified**: Onboarding and implementation services are offered in three tiers: "Self-guided", "Managed" ("Have our team lead your implementation, from configuration to training") and "Bespoke". "Existing data migration" imports notes, feedback, resumes and employee profiles — [Pricing](https://www.workable.com/pricing); [Features](https://www.workable.com/features)
- **Verified**: Workable says "85% of users have never needed to contact us". In-house support is by web chat, email or phone — [Features](https://www.workable.com/features)
- **Verified**: User provisioning: "Invite new users in seconds or let colleagues join automatically using your company email domain. When added to a hiring team, accounts are created and given the right role for that job." — [Features](https://www.workable.com/features)

### Inferences
- **Assumption**: Workable uses a "1 account = 1 legal brand = 1 subscription" tenancy model. There is no parent/child (agency or holding-company) hierarchy. Groups with several brands pay for each account, and reporting cannot be consolidated across accounts. This is an opening for Marthire if it targets African groups or NGOs with several country offices or brands under one contract.
- **Assumption**: The trial is deliberately gated (one job, account review, no free Indeed/LinkedIn exposure) to deter job-posting fraud. The same anti-fraud stance shows up in the job review queue (section 2).

### Gaps
- I could not see the sign-up form fields or the in-app setup wizard without signing up, which was out of scope.
- I found no public documentation of a single account hosting several brand careers pages.

---

## 2. Job creation: templates, AI job descriptions, fields, hiring team, requisitions and approvals, publishing, statuses, internal jobs, referrals

### Takeaway
A job is created in a multi-tab job editor. Tabs cover details and description, the application form, a "Workflow" tab for pipeline stages and the tools attached to each stage, "Find Candidates" for job boards and sourcing, and the hiring team. Publishing sends the job into a Workable human review queue before it goes out to 200+ boards. Headcount approval sits upstream in an optional "Hiring Plan" (requisitions, Premier and up) with sequential approval groups. Jobs move through Draft, Published (In review), Published, Used internally, Used confidentially and Archived.

### Cited Findings
- **Reported**: Job statuses:
  - **Draft**: saved but not published. No candidates can be added. Accounts can hold up to 50 drafts, or 400 with Hiring Plan.
  - **Published (In Review)**: "When you click Publish in the job editor, your job enters the review queue, where our experienced specialists will check it so that it matches the job posting guidelines. This process helps protect candidates and users from potential fraud."
  - **Published (Careers page only)**: done by unpublishing from all free boards.
  - **Published**: boards take 12–36 hours to show the job.
  - **Used Internally**: no external applicants. Visible on the Referrals portal.
  - **Used Confidentially**: visible only to the hiring team and Super Admins.
  - **Archived**: read-only. Candidates can be copied or moved to other jobs. Archived jobs can be unarchived or duplicated. — [Help: Managing job statuses](https://help.workable.com/hc/en-us/articles/115011883727)
- **Reported**: Publishing rights:
  - "only Super Admins (and Recruiters for their assigned departments or locations) can publish jobs".
  - A Hiring Contributor who clicks Publish sends a "publish request" to an admin. — [Help: Managing job statuses](https://help.workable.com/hc/en-us/articles/115011883727)
- **Reported**: Internal jobs:
  - Visible on the Referrals portal and to all account members.
  - Can have "an internal hiring team and external recruiters".
  - Accept candidates by manual upload or the job mailbox.
  - Count as an active job slot. — [Help: internal-only jobs](https://help.workable.com/hc/en-us/articles/115012121508)
- **Reported**: Job fields, as the mobile 5-step flow shows them:
  1. Title (max 80 characters, with suggested titles).
  2. Location, as On-site, Hybrid or Remote, with up to 5 locations and a "Show location on careers page" toggle.
  3. Description, in a rich-text editor with importable location-based benefits.
  4. Application form, where each field can be mandatory, optional or hidden.
  5. Publish, or pick a status.

  Desktop-only fields: "Department, Company industry, Job function, Employment details, Annual salary, Custom questions & custom fields". Edits take 6–24 hours to reach boards. — [Help: jobs in the mobile apps](https://help.workable.com/hc/en-us/articles/7214481833111)
- **Reported**: The status path Published → Used Confidentially must pass through Used Internally first — [Help: jobs in the mobile apps](https://help.workable.com/hc/en-us/articles/7214481833111)
- **Verified**: AI job descriptions. Older feature: "AI job description generator: Create role-specific job descriptions tailored to your company in seconds". Newer: the "Job Brief Agent" is "Included" on every plan — [Features](https://www.workable.com/features); [Pricing](https://www.workable.com/pricing)
- **Reported**: For Agent jobs, "a guided conversation drafts the job description and builds the ICP" (Ideal Candidate Profile) — [Help: Getting started with the Workable Agent](https://help.workable.com/hc/en-us/articles/41050763193623-Getting-started-with-the-Workable-Agent)
- **Verified**: Hiring Plan and requisitions: "Approve headcount before sourcing starts. Multi-level approvals, budget controls and compensation bands checked against market benchmarks". Hiring Plan is greyed out on Standard and included on Premier and Enterprise — [Home](https://www.workable.com/); [Pricing screenshot](https://www.workable.com/pricing) (`workable-pricing-1_20.png`)
- **Reported**: Requisition setup (Premier and Enterprise):
  - Enabled in Settings → Hiring Plan.
  - Optional auto-generated requisition codes, with a prefix and starting number.
  - Configurable requisition fields: Paragraph, Short text, Yes/No, Numeric, Date, File (10MB), Dropdown, Multiple choice, and Salary (amount, currency, frequency).
  - Admins can choose which field edits trigger re-approval.
  - "After activating requisitions, candidates must be attached to a requisition before they can be moved to the Hired stage." — [Help: Hiring Plan settings](https://help.workable.com/hc/en-us/articles/360013097254)
- **Reported**: Approval workflows:
  - "Each requisition ... must be approved before it can be opened and there is no way to bypass this process."
  - Approvals are sequential, group by group.
  - Approvers can be any user, the Admin group, or the Recruiter, Hiring manager, Hiring contributor or Candidate reviewer group for that department or location.
  - There is a required default workflow plus optional custom workflows matched on department and location.
  - Approvers act from the Hiring Plan dashboard's "Need approval" tab, or from an Inbox item, with email alongside. A rejection note is visible to stakeholders.
  - Admins can "Send reminder" to the current group.
  - After approval, the Requisition Owner or a Super Admin "opens" the requisition. — [Help: Approving/rejecting requisitions](https://help.workable.com/hc/en-us/articles/17873118957847); [Help: Hiring Plan settings](https://help.workable.com/hc/en-us/articles/360013097254)
- **Reported**: Requisition statuses are "pending, approved, open, reserved, filled" (title of a related article linked from [Help: job statuses](https://help.workable.com/hc/en-us/articles/115011883727)).
- **Reported**: Requisitions and the Agent: approve the requisition, create the job, then set the ICP and switch the Agent on. "Your approvals do not change." — [Help: Using the Agent with requisitions](https://help.workable.com/hc/en-us/articles/41079512539671)
- **Verified**: Job boards:
  - "Post your job to 200+ job boards simultaneously" ([Features](https://www.workable.com/features)).
  - "top job boards across all industries in over 100 countries, and every major social media platform".
  - "Indeed Platinum and LinkedIn Preferred Partner" ([Home](https://www.workable.com/)). The customers page says "LinkedIn Platinum ATS Partner 2026" and "Indeed Platinum ATS Partner 2026" ([Customers](https://www.workable.com/customers)).
- **Reported**: Free vs premium boards:
  - Free posts sink by posting date. Some free boards offer time-limited sponsorship, for example 30 days.
  - Premium boards are pay-to-post, either bought through Workable (invoiced in Billing) or through the employer's own board slots (billed by the board).
  - Boards are chosen per job location in the editor's "Find Candidates" section, using the "Free" and "Premium job board" tiles, with one tab per job location. — [Help: free vs premium boards](https://help.workable.com/hc/en-us/articles/115012243267)
- **Reported (snippet)**:
  - Premium boards shown depend on "country, company industry, and job function".
  - Free boards include Indeed organic, Glassdoor via Indeed, Adzuna, CareerJet and Google for Jobs.
  - Workable's own "Jobs by Workable" board offers free and paid postings.
  - Dozens of premium boards were added via VONQ. — [Help result](https://help.workable.com/hc/en-us/articles/115012441868); [Workable blog](https://resources.workable.com/backstage-at-workable/50-new-job-boards-for-dei-tech-jobs)
- **Verified**: Referrals:
  - "Employee referral program: Set up an internal job board with automatic notifications, easy submission options, social sharing tools, and a gamified reward system."
  - "Referral management dashboard" covering status, bonuses and reports.
  - Referrals are listed as "Included" only on Premier and Enterprise. — [Features](https://www.workable.com/features); [Pricing](https://www.workable.com/pricing)
- **Verified**: Social promotion: "Use AI to automatically identify and display your job ad to 1000+ relevant passive candidates on their social media feeds" — [Features](https://www.workable.com/features)

### Inferences
- **Assumption**: Workable's job model has 2 levels: Requisition (headcount and budget object, optional, approval-gated), then Job (posting and pipeline container), then Candidates. A requisition can be "reserved" or "filled" against hires. Marthire could copy the separation of headcount approval from posting.
- **Assumption**: The human review queue on publishing is a trust and safety feature that matters in markets with job-scam problems, which includes several African markets. It is worth a Marthire equivalent (automated plus manual review of new employers and posts).

### Gaps
- No public list of job templates or the full desktop job-editor field list beyond the mobile article.
- I could not get the complete premium board list or prices, or confirm specific African boards (see section 17).

---

## 3. Applications and ATS: form builder, screening and knockout questions, pipeline and stages, moving and disqualifying, bulk actions, duplicates, profile and timeline, parsing, tags, talent pool

### Takeaway
Workable is job-centric. Every candidacy is a separate per-job candidate profile keyed on email. Each job has its own pipeline built from stage types, with "Sourced/Applied" required at the start and "Hired" at the end. Disqualification is a soft state (a "Disqualified" tab at the stage reached) with optional or required reasons. Knock-out Yes/No questions auto-disqualify. Duplicates are detected per job by email, and merging is not supported.

### Cited Findings
- **Verified**: "Custom application forms", "Mobile-friendly applications", "Auto-fill resume applications", "Apply with LinkedIn integration", "Indeed Easy Apply integration" and "Automated resume parsing" are in all plans — [Pricing](https://www.workable.com/pricing)
- **Reported (snippet)**: Knock-out questions:
  - Set on custom Yes/No questions. "No" answers auto-disqualify.
  - Custom questions sit in the second half of the form.
  - Cloning a job copies the form; new jobs don't inherit custom questions. — [Help result](https://help.workable.com/hc/en-us/articles/115012238688); [Help result](https://help.workable.com/hc/en-us/articles/115012087467)
- **Reported**: The "Doesn't have required qualifications" disqualification reason "cannot be deleted because it's used for knock-out question auto-disqualifications" — [Help: customize disqualification reasons](https://help.workable.com/hc/en-us/articles/28585282269463-Can-I-customize-disqualification-reasons)
- **Reported**: Candidates who fail a knock-out question use no Agent credits — [Help: Getting started with the Agent](https://help.workable.com/hc/en-us/articles/41050763193623-Getting-started-with-the-Workable-Agent)
- **Reported**: Pipeline structure:
  - "Sourced/Applied" are "default required stages". Hired is final ("Do not add stages after Hired", because it breaks hire and referral reporting).
  - Recommended example: Sourced/Applied → Shortlist → Phone Screen → Assessment → Hiring Manager Interview → Exec Interview → Offer → Hired.
  - Suggested size is "12 stages or fewer". Build pipelines for "types of jobs, not for specific jobs", segmented by department and location. — [Help: Recruiting pipeline best practices](https://help.workable.com/hc/en-us/articles/4413312707991)
- **Reported**: Every custom stage must map to a standard stage type (for example "HR interview" and "Final interview" both map to type "Interview") so reports stay consistent. Accounts start with a default template. Disqualifying uses the "red hand" button. Disqualified candidates move to a "disqualified" tab at the last stage reached, and their history stays (article last modified Sep 2023; may be dated) — [Workable resources: managing pipelines](https://resources.workable.com/hiring-with-workable/how-to-manage-recruiting-pipeline)
- **Verified**: "Custom hiring pipelines: Create customized hiring workflows to match your specific recruitment needs and processes for different roles" — [Features](https://www.workable.com/features)
- **Reported**: Disqualification reasons:
  - Reasons have a type, `candidate_rejected` or `candidate_withdrew`.
  - Defaults can be removed, except "Doesn't have required qualifications".
  - Customization is "exclusively available for customers with an annual subscription" and is done by sending a CSV to Implementation or Support, not self-serve. — [Help: customize disqualification reasons](https://help.workable.com/hc/en-us/articles/28585282269463-Can-I-customize-disqualification-reasons)
- **Reported (snippet)**: Admins can set reasons to optional or required. "By default, rejection reasons will be enabled and optional." Example default: "Doesn't have required qualifications | Candidate rejected" — [Help result](https://help.workable.com/hc/en-us/articles/26016196932247)
- **Reported**: Duplicate handling:
  - "Workable determines duplicate candidates by email on a job basis and not generally for the entire account."
  - A re-application to the same job by a candidate who hasn't been engaged overwrites the previous one. If the candidate has been engaged, nothing updates.
  - A candidate who was sourced or uploaded and then applies gets a "Verify your application" email. On verification the data merges into the sourced profile, and the candidate moves Sourced→Applied (or back to Qualified if previously disqualified).
  - Referral collisions: the first source wins, so a later referrer gets no reward.
  - A candidate in several jobs has one profile per job, with "Also in x other jobs" shown on the Candidates page and profile.
  - "merging candidate profiles is not supported". — [Help: duplicate and multiple applications](https://help.workable.com/hc/en-us/articles/115013695147)
- **Reported (snippet)**: Bulk actions sit in a toolbar at the bottom of the Candidates list. They cover email (including self-schedule links), text, sending Workable Video Interviews or assessments, and "Add tags" under more actions — [Help result](https://help.workable.com/hc/en-us/articles/7698460669463); [Help result](https://help.workable.com/hc/en-us/articles/115015410808)
- **Reported (snippet)**: Tags are visible to the hiring team but not to candidates. Clicking a tag filters the list — [Help result](https://help.workable.com/hc/en-us/articles/115015410808)
- **Verified**: "Talent CRM database: Manage your talent pool in one searchable database ... Easily filter, move candidates through stages, and take actions in a few clicks" — [Home](https://www.workable.com/). Also: "Candidate database management: Keep track of past applicants and create talent pools for future opportunities. Tag, categorize, and search" — [Features](https://www.workable.com/features)
- **Verified**: Other screening tools:
  - "Customizable candidate profiles: Add custom fields ... while protecting sensitive data like salary details"
  - "Anonymized screening: Hide identifying candidate details during initial resume review"
  - "Intelligent resume parsing: Automatically extract and anonymize key details from resumes" — [Features](https://www.workable.com/features)
- **Reported**: Google Gemini "may be used for CV parsing" — [Subprocessors](https://www.workable.com/subprocessors)
- **Reported**: A "Talent Pool" exists (article "Using the Talent Pool"). Talent-pool candidates cannot be texted — [Help: job statuses, related articles](https://help.workable.com/hc/en-us/articles/115011883727); [Help: texting countries](https://help.workable.com/hc/en-us/articles/360050039753)

### Inferences
- **Assumption**: The per-job profile model (no global person record, no merge) is simple, but it fragments candidate history across jobs. Marthire could add a person-level identity layer with per-application records, plus merge and dedupe, and use that as a differentiator.
- **Assumption**: The stage → stage-type mapping is the key design choice that lets jobs have custom pipelines while reports still aggregate. Marthire should copy it.

### Gaps
- The exact default pipeline stage list for a new account was not confirmed. Only "Sourced, Applied, ..., Hired" plus the examples above are documented.
- The full list of stage types and the default disqualification reasons are only available in a CSV I could not open.

---

## 4. Sourcing: People Search / Search with AI, Chrome extension, AI recommendations, referrals, careers page

### Takeaway
Sourcing is built into each job's "Find Candidates" area. "Search with AI" (formerly People Search / AI Recruiter) runs over a database of over 400M passive profiles. There are automatic AI recommendations and resurfacing of past candidates. The Chrome/LinkedIn extension now only adds or looks up profiles. Autonomous sourcing with outreach is the paid, credit-based Sourcing Agent.

### Cited Findings
- **Verified**: "400m+ searchable candidate profiles: Search and filter our extensive passive candidate database ... Search yourself or use AI". "AI-powered candidate recommendations ... from a pool of 400 million profiles. Included with all plans. For autonomous sourcing, see Workable Agent." — [Features](https://www.workable.com/features)
- **Verified**: "Resurface candidates: AI automatically identifies and resurfaces qualified past candidates from your existing talent pool whenever you post new job openings" — [Features](https://www.workable.com/features)
- **Verified**: "Chrome LinkedIn extension: Effortlessly add LinkedIn profiles, powered by LinkedIn PDF download functionality". The "LinkedIn RSC integration" (Recruiter System Connect) is in all plans — [Features](https://www.workable.com/features); [Pricing](https://www.workable.com/pricing)
- **Reported (snippet)**: "you will no longer be able to use Search with AI through the Chrome Extension". People Search / AI Recruiter was renamed "Search with AI", found under a job's "Find Candidates" → "Passive Candidates". The extension still looks up and adds prospects while browsing — [Help: Chrome extension](https://help.workable.com/hc/en-us/articles/115012909948-Workable-Chrome-Extension-for-candidate-sourcing); [Workable blog](https://resources.workable.com/backstage-at-workable/introducing-workables-updated-chrome-extension/)
- **Reported**: From mobile, "Find candidates" "will auto-source passive candidates with Search with AI" — [Help: jobs in mobile apps](https://help.workable.com/hc/en-us/articles/7214481833111)
- **Reported**: The data-enrichment subprocessors ContactOut, Deeptrace/Coresignal and RocketReach suggest where profile and contact data comes from — [Subprocessors](https://www.workable.com/subprocessors)
- **Verified**: The Sourcing Agent "Searches 400M+ profiles, finds strong fits before anyone applies, and sends each a personalised message - continuously, for every role" — [Home](https://www.workable.com/). It costs "2 AI credits each time a passive candidate is identified and added to your pipeline" — [Pricing](https://www.workable.com/pricing)
- **Verified**: "Jobs by Workable: Access Workable's job board to send targeted job recommendations and source resumes from opted-in candidates" — [Features](https://www.workable.com/features)

### Inferences
- **Assumption**: The 400M database is global and LinkedIn-like. Its depth for African talent is unknown and probably thin outside tech and professional roles. A Marthire database built from local applicants could be a stronger asset in-region.

### Gaps
- Regional coverage of the 400M profile database (Africa) is not published.
- Current per-plan sourcing quotas outside the Agent (profile views and searches) are not published. The trial allows 75 Search with AI credits.

---

## 5. Candidate search and filtering across the database

### Takeaway
There is one account-wide Candidates page. It shows the latest profile per person, with other candidacies nested under it. Filters cover tags, location, custom fields and evaluations, plus keyword and Boolean search into resume content. Search URLs can be shared.

### Cited Findings
- **Reported (snippet)**: Candidate search can be narrowed by tags, location, custom fields and evaluations. A search URL can be shared with teammates who see the same candidates — [Help result](https://help.workable.com/hc/en-us/articles/4981424570135)
- **Reported**: The Candidates page shows "by default the most recent profile ... from the candidate pool that a member can view", with the rest under "Also in x other jobs". Candidacies in jobs the user isn't on are listed but not clickable — [Help: duplicates](https://help.workable.com/hc/en-us/articles/115013695147)
- **Reported**: Mobile "Search" finds candidates "(including skills and resume details), jobs, events ... and employees" — [Help: Mobile dashboard overview](https://help.workable.com/hc/en-us/articles/360039694933)
- **Reported (snippet)**: The candidate-management page lists Boolean search, bulk actions and tagging — [Workable candidate management](https://workable.com/features/candidate-management)
- **Verified**: "Talent CRM database: Manage all applicants in one searchable database, with easy filtering and organization of candidate information" — [Features](https://www.workable.com/features)
- **Reported**: The MCP/API "Advanced search" offers "three-step field discovery, option lookup, and search for candidates, employees, and profile updates" — [Workable MCP server docs](https://workable.readme.io/reference/workable-mcp-server)

### Inferences
- **Assumption**: Search visibility is permission-scoped. Users only see candidates in jobs they are on, unless they are Admin. That matches the hiring-team model in section 7.

### Gaps
- Saved searches and smart lists are not documented on the public pages I could reach.

---

## 6. Interviews: self-scheduling, calendar sync, video (one-way and live), interview kits and scorecards, panels

### Takeaway
Scheduling runs on two-way Google and Microsoft 365 calendar sync. It offers candidate self-scheduling and self-rescheduling links, multi-part (panel or back-to-back) interviews, and Zoom/Teams/Meet links. Workable's own one-way video interviews and native assessments are "premium tools" attached to a pipeline stage. Interview kits generate scorecards per stage and roll up into an aggregate view.

### Cited Findings
- **Verified**: All plans include "Self-scheduled interviews", "Two-way calendar sync (Gmail/365)", "Interview kits and scorecards", "Multi-part interviews", "Zoom/Teams/Meet integration" and "Standardized evaluation tools" — [Pricing](https://www.workable.com/pricing)
- **Verified**: "Candidate self-scheduling: ... automatic calendar syncing and time zone detection". "Comprehensive interview coordination: Set up multi-part interviews, add custom event details, and provide location maps" — [Features](https://www.workable.com/features)
- **Reported (snippet)**: Self-rescheduling is available to all customers using Google or Microsoft calendar integrations. Recruiters can cap daily self-scheduled interviews for high-volume screening. The self-schedule link can be sent on behalf of a coworker — [Workable blog: self-rescheduling](https://resources.workable.com/interview-scheduling-software-candidate-rescheduling); [Workable blog: self-scheduling](https://resources.workable.com/backstage/halve-your-time-to-interview-with-interview-self-scheduling)
- **Verified**: "One-way video interviews: Conduct one-way video interviews to efficiently screen candidates at scale, replacing traditional phone screenings" — [Features](https://www.workable.com/features)
- **Verified**: Video interviews are a $109/mo add-on on Standard and included on Premier and Enterprise — [Pricing](https://www.workable.com/pricing)
- **Reported**: Video interviews and assessments are attached in the job's "Workflow" tab by choosing a stage. A send button then appears on candidates at that stage.
  - Standard plans get free limited use: 5 per month on monthly billing or 20 on annual, refreshed every 3 months.
  - "Canceling and resending an invitation will not consume a new invitation." — [Help: Free limited access to premium tools](https://help.workable.com/hc/en-us/articles/4403905583511)
- **Reported (snippet)**: Video interviews can only be added to stages of type "Phone Screen" or "Interview" — [Help result](https://help.workable.com/hc/en-us/articles/360042640034)
- **Reported**: Vonage Business/TokBox (video) and Deepgram (audio transcription) are subprocessors — [Subprocessors](https://www.workable.com/subprocessors)
- **Reported (snippet)**: Interview kits:
  - Attach to Phone Screen, Assessment and Interview stages.
  - Can be created from scratch, imported from templates or another job, or generated from job requirements.
  - Scorecards for upcoming interviews are in the "Agenda", reached by the calendar icon in the black top toolbar. — [Help result](https://help.workable.com/hc/en-us/articles/115012304987)
- **Reported**: Admins create company-wide or department kit templates, and hiring managers add role questions.
  - A scorecard is auto-generated with each kit and appears on the candidate profile, the Agenda and the Inbox.
  - Results can be viewed individually or aggregated.
  - An interviewer who missed the interview can leave a "basic evaluation". (Article dated Jun 2024.) — [Workable blog: interview kits & scorecards](https://resources.workable.com/backstage/interview-kits-scorecards)
- **Verified**: "AI interview question generator: Generate industry and role-specific interview questions" — [Features](https://www.workable.com/features)

### Inferences
- **Assumption**: Live video is delegated to Zoom, Teams and Meet, while one-way async video is native. For African markets with low bandwidth, Marthire could differentiate with low-data async video or voice and WhatsApp-based screening.

### Gaps
- Scorecard rating-scale labels and the overall recommendation options were not found on public pages.
- One-way video settings (time limits, retakes) were not found on public pages.

---

## 7. Collaboration: roles and permissions, comments, @mentions, evaluations, decisions, offers and e-signature, approvals

### Takeaway
Permissions work in two layers.
1. An account access level: Admin, Standard or Restricted, plus External Recruiter.
2. A per-job hiring-team role: Recruiter, Hiring manager, Hiring contributor or Candidate reviewer.

Premier and up can toggle 55 role permissions. Enterprise adds layered "permission sets". The split between private and normal comments and emails, together with offer and salary visibility, is the main confidentiality control. Offers use .docx e-signature templates with optional approval chains (Premier and up).

### Cited Findings
- **Reported**: Recruiting access levels:
  - "Admin": everything, including settings, all jobs and reporting.
  - "Standard": the flexible level. "A single user with standard can be a Hiring Manager for one job and a Hiring Contributor for another job." Recruiters are Standard users with admin-like rights on their assigned departments and locations.
  - "Restricted": Candidate Reviewers who "only review resumes, leave internal evaluations and comments, and make referrals".
  - There is a separate "External Recruiter" role for agencies. — [Help: Choosing the right recruiting access level](https://help.workable.com/hc/en-us/articles/360007609053)
- **Reported**: What each hiring-team role can do:
  - **Recruiter**: all candidate actions in their jobs, private comments and emails, offer details, publishing for assigned departments and locations, buying premium postings. No account settings.
  - **Hiring Manager**: all candidate actions, private comments and emails, offer details. Cannot publish (can request it).
  - **Hiring contributor**: full interaction (evaluate, comment, email) but "cannot record or view private comments and emails or offer letter details".
  - **Candidate reviewer**: evaluate and comment only. "cannot send emails, schedule events ... or move candidates". — [Help: access levels](https://help.workable.com/hc/en-us/articles/360007609053)
- **Reported**: "Managing and customizing roles and permissions" (Premier and Enterprise):
  - The 4 hiring roles (Recruiter, formerly "Recruiting Admin"; Hiring manager; Hiring contributor, formerly "Standard Member"; Candidate reviewer, formerly "Reviewer") are customizable.
  - 55 permissions are grouped into "Job management", "Candidate profile & progression", "Candidate communication", "Team collaboration & internal tools", "Candidate evaluation & screening tools", "Offers & hiring decisions" and "Post-hire actions".
  - Rules: disabling a permission on a higher role disables it on lower roles, and enabling it on a lower role enables it on higher roles.
  - Child permissions depend on parent permissions.
  - "View jobs" and "View candidate profile and timeline" are mandatory. — [Help: customizing roles](https://help.workable.com/hc/en-us/articles/33608795191959)
- **Reported**: Permission sets (Company, Recruiting and HR permissions such as "Manage API tokens", "View and manage all requisitions", "View Recruiting reports") are "Enterprise plans only". The job-level "Manage Agent actions" permission is off by default — [Help: Permissions glossary](https://help.workable.com/hc/en-us/articles/37342331020567-Permissions-glossary)
- **Verified**: Preset roles are described as "Recruiter, Hiring Manager, Contributor, and Reviewer". "Advanced permission sets: Layer additional access controls on top of roles ... such as Finance, IT, or regional leads". "Governed data sharing" on Enterprise. "Audit logging" — [Features](https://www.workable.com/features)
- **Verified**: "Additional permission sets" is greyed out on Standard and Premier and active on Enterprise only — [Pricing screenshot](https://www.workable.com/pricing) (`workable-pricing-1_20.png`)
- **Verified**: "Candidate profile sharing: Share candidate profiles with team members to gather feedback, facilitate discussions" — [Features](https://www.workable.com/features)
- **Reported**: Offers:
  - E-signature documents are uploaded .docx templates of type "offer".
  - A 3-step send wizard.
  - Internal approval chains on offer templates (Premier and Enterprise). The default is to send automatically after final approval and any internal counter-signature.
  - The candidate must sign every document to accept. — [Help: offer approvals](https://help.workable.com/hc/en-us/articles/360001165533); [Help: sending offers](https://help.workable.com/hc/en-us/articles/360039944893) (fetched as summaries)
- **Verified**: "Offer management: Create and send offer letters using customizable templates. Manage approval flows, collect e-signatures, and run integrated background checks" — [Home](https://www.workable.com/). "Native e-signatures and integrations" and "Offer letter templates" are in all plans — [Pricing](https://www.workable.com/pricing)
- **Reported**: Dropbox International (Ireland) is the subprocessor for "digital signatures" — [Subprocessors](https://www.workable.com/subprocessors)
- **Reported**: Approvals (requisitions and offers) and to-dos arrive in the Workable "Inbox" and by email — [Help: approving requisitions](https://help.workable.com/hc/en-us/articles/17873118957847)

### Inferences
- **Assumption**: The private-versus-internal comment and email split, combined with offer and salary visibility per role, is a cheap but effective confidentiality model that Marthire can copy. It maps cleanly onto policy-based authorization (gates and policies per job membership), which fits the user's no-inline-authz rule.

### Gaps
- @mentions and comment threading behaviour is not documented on the pages I reached (likely present).
- I found no public description of a formal "hiring decision" object separate from moving a candidate to Offer or Hired.

---

## 8. Assessments: built-in and partner

### Takeaway
Workable has native "science-backed" cognitive and personality tests, attached to stages like video interviews. It also has partner assessment integrations through the developer partner program.

### Cited Findings
- **Verified**: "Science-backed assessments: Administer science-backed cognitive and personality tests directly through the Workable platform". Assessments are a $59/mo add-on on Standard and included on Premier and Enterprise — [Features](https://www.workable.com/features); [Pricing](https://www.workable.com/pricing)
- **Reported (snippet)**:
  - 4 cognitive tests (abstract reasoning, numerical comprehension, verbal comprehension, attention and focus) built with testing experts at "Psycholate".
  - A Big-5 personality test in short and extended versions.
  - "5 personality and cognitive assessments" chosen in the job editor. — [Help result](https://help.workable.com/hc/en-us/articles/1500000101201); [Workable blog](https://resources.workable.com/backstage/workable-assessments)
- **Verified**: The developer partner program has an "Assessments" category: "Let customers set up tests from your platform directly within their Workable hiring process". Other categories are Sourcing, Video interviews, Background checks, and HRIS/onboarding — [Developers](https://www.workable.com/developers)

### Gaps
- No current list of partner assessment vendors. The partner directory (partners.workable.com) was not crawled successfully.

---

## 9. Communication: email templates, inbox and email sync, SMS, automated stage messages, team notifications

### Takeaway
Candidate email runs through two-way Gmail and Outlook sync with templates. "Automated actions" send emails or texts on stage events, scoped by job, department or stage. Two-way SMS is a paid add-on on Standard with narrow country coverage. The in-app "Inbox" is the team notification and approval queue.

### Cited Findings
- **Verified**: "2-way email and calendar integration: Sync with email and calendar apps such as Google and Microsoft Outlook". "Automated recruitment tasks: Create custom email templates and workflows to automate repetitive tasks based on job, department, or hiring stage" — [Features](https://www.workable.com/features). "Automated actions" are in all plans — [Pricing](https://www.workable.com/pricing)
- **Reported (snippet)**: Automated actions are set up in Settings → Automated Actions. You pick a template, then set triggers and timing.
  - Video interview and assessment automations only fire if those tools are attached to the stage.
  - Disqualification automations are recommended for standardized stages. — [Help result](https://help.workable.com/hc/en-us/articles/1500007691921); [Help: automation tips](https://help.workable.com/hc/en-us/articles/1500009829662)
- **Verified**: "Candidate text messaging: Communicate with candidates via SMS messages". The homepage claims "98% response rates and 60x faster replies than email alone". Texting costs +$89/mo on Standard and is included on Premier and Enterprise — [Features](https://www.workable.com/features); [Home](https://www.workable.com/); [Pricing](https://www.workable.com/pricing)
- **Reported**: Texting mechanics:
  - Two-way, started from the candidate profile, and needs a stored phone number.
  - Eligibility depends on the candidate's phone country code.
  - Up to 1600 characters per message. STOP, UNSUBSCRIBE or CANCEL opts out.
  - Not available for Talent Pool candidates. Only for active jobs.
  - Numbers are released when a job is archived.
  - Workable advises written consent over email before texting sourced or uploaded candidates.
  - Supported languages are English and Greek. — [Help: texting supported countries](https://help.workable.com/hc/en-us/articles/360050039753)
- **Reported**: Twilio is the texting subprocessor and Mailgun the email subprocessor — [Subprocessors](https://www.workable.com/subprocessors)
- **Verified**: "Personalized email creator" (AI) and "Automated candidate outreach" (AI-written outreach emails, "Included with all plans") — [Features](https://www.workable.com/features)
- **Verified**: "Candidate surveys: Gather insights on candidate experience using customizable survey forms sent to applicants at various stages" — [Features](https://www.workable.com/features)
- **Reported**: Requisition approvals create an Inbox item, which is archived once acted on, plus an email. The mobile bottom nav has "Inbox (action items and notifications)" — [Help: approving requisitions](https://help.workable.com/hc/en-us/articles/17873118957847); [Help: Mobile dashboard](https://help.workable.com/hc/en-us/articles/360039694933)
- **Verified**: The Engagement Agent "messages candidates directly to confirm interest and collect missing information" — [Features](https://www.workable.com/features). It costs "10 credits per session when a candidate provides at least one answer" — [Pricing](https://www.workable.com/pricing)

### Inferences
- **Assumption**: WhatsApp, the dominant candidate channel in much of Africa, is not mentioned anywhere I looked. Combined with the missing SMS coverage for Nigeria, Kenya and Ghana (section 17), this is a clear gap Marthire can fill.

### Gaps
- Per-user notification settings and digest options were not documented on the pages I reached.

---

## 10. Analytics: reports and dashboards, by plan

### Takeaway
All plans get a "Full reporting suite" of pre-built recruiting reports: pipeline, sources, time to hire and fill, EEO/OFCCP compliance (US only), activity log, hiring funnel and candidate flow. Exports and scheduled emails are included. The custom report builder (and, on Enterprise, governed sharing and permission sets) is Enterprise-only.

### Cited Findings
- **Verified**: "Pre-built reports: Instant insights with ready-made reports for pipeline performance, time-to-hire, diversity, and source effectiveness - fully editable". Other reporting features:
  - "Custom report builder"
  - "Customizable dashboards"
  - "Export ... to Excel, CSV, or PDF"
  - "Automated report emails ... daily, weekly, or monthly"
  - "BI-data link"
  - "Governed data sharing" on Enterprise — [Features](https://www.workable.com/features)
- **Verified**: "Full reporting suite" is in all plans. "Custom report builder" is greyed out on Standard and Premier and active on Enterprise — [Pricing](https://www.workable.com/pricing); `workable-pricing-1_20.png`
- **Reported (snippet)**: Report types:
  - Status reports: "Job pipeline, Candidate details, Activity log".
  - The Candidate sources report shows source, views ("all time" only), total, moved forward and hired.
  - "Time to fill" runs from requisition Open to Filled. "Time to Hire" runs from first engagement to the Hired stage.
  - The "Compliance (EEO/OFCCP)" report uses applicant surveys and covers US jobs only.
  - Hiring funnel and Candidate flow reports also exist. — [Help result](https://help.workable.com/hc/en-us/articles/8808063238935); [Help: Recruiting reports section](https://help.workable.com/hc/en-us/sections/18692260909975-Recruiting-reports)
- **Reported**: The Activity log report can be filtered by Agent to audit its actions, and the Candidate sources report shows Agent-sourced candidates — [Help: Getting started with the Agent](https://help.workable.com/hc/en-us/articles/41050763193623-Getting-started-with-the-Workable-Agent)
- **Reported (older, 2019; modified 2023)**: The earlier names were Current Pipeline, Candidate Breakdown (CSV), Historic Pipeline and Candidate Sources — [Workable resources: recruiting reports](https://resources.workable.com/hiring-with-workable/workable-recruiting-reports)
- **Third-party**: G2 reviewers' most common complaint is reporting limits and customizability (search snippet of the G2 review listing) — [G2](https://www.g2.com/products/workable/reviews)

### Gaps
- No public plan matrix for individual pre-built reports beyond "Full reporting suite in all plans".

---

## 11. Automation and AI: names, functions, limits and compliance

### Takeaway
Workable's AI is now led by the **Workable Agent**, generally available in June 2026, which has 4 parts:
- **Job Brief Agent**: free.
- **Sourcing Agent**: credit-based.
- **Screening Agent**: credit-based.
- **Engagement Agent**: credit-based.

The Agent works from an "Ideal Candidate Profile" (ICP) with up to 14 criteria, scores candidates 0–100 with reasons, can auto-advance or auto-disqualify, and chats with candidates while disclosing that it is AI. Older AI features are included in all plans: generators, Search with AI, screening summaries and match scores, parsing, and resurfacing. Workable also positions itself as "MCP-native".

### Cited Findings
- **Verified**: Homepage positioning: "A TALENT MANAGEMENT PLATFORM FOR AN AGENTIC WORLD — The agent recruits. You manage talent." Key Agent claims:
  - "Evaluates every inbound candidate against up to 14 job criteria".
  - "Strong fits auto-advance, clear no's are routed out - and you can override any call in seconds".
  - "It inherits your security and access model".
  - Stats: "400M+", "~2x response rate vs. standard templates", "24/7". — [Home](https://www.workable.com/)
- **Verified**: The 8 steps of the AI page flow:
  1. Understands the role and ICP.
  2. Fine-tunes the ICP: "Mark must-haves, add disqualifiers, choose what shows in the job post".
  3. Sources from 400M+ profiles.
  4. Sends personalised emails.
  5. "Fills gaps. Chats with candidates".
  6. Scores responses, CVs and profiles.
  7. Moves strong candidates to the shortlist or invites them to a screening call.
  8. Hands over to the team.

  Controls on the same page:
  - "Configure the Agent per account, per job, and per candidate. Set sourcing parameters, screening thresholds, engagement rules, and scoring weights."
  - "Every action ... is logged and reversible. The agent stops the moment you engage a candidate."
  - "Admin kill switch".

  Compliance claims on the same page:
  - "Workable Agent is aligned with the EU AI Act."
  - "protected characteristics are excluded by design. Low-confidence inferences pass to a human."
  - Participation in "AIXPERT and AutoFair research on AI fairness". — [Workable AI](https://www.workable.com/workable-ai)
- **Verified**: Plan and credit model:
  - "Job Brief Agent: Included". Sourcing, Screening and Engagement Agents "Uses AI credits".
  - "Each ATS plan comes with 3,000 complimentary AI credits".
  - Per-action costs: Evaluate = 1 credit per screening; Source = 2 credits per passive candidate added; Chat = 10 credits per session with at least one answer.
  - Bundles: 5,000 at $0.12 ($600), 10,000 at $0.10 ($1,000), 50,000 at $0.095 ($4,750), or custom above that.
  - "AI credits expire 1 year from purchase. Non-refundable. Free trial does not include Workable Agent". — [Pricing](https://www.workable.com/pricing)
- **Conflict**: The June 2026 GA announcement said paid accounts get "1,000 free credits" and "One credit covers one candidate" ([Workable blog: Agent GA](https://resources.workable.com/workable-agent-ga), dated 16 Jun 2026). The current pricing page and help centre say 3,000 credits and per-action pricing. Treat the pricing page (Dec 2026) as current.
- **Reported**: Agent mechanics:
  - It only works on jobs created through the Agent-powered creation flow. Existing live jobs can be "upgraded".
  - The ICP holds must-haves, nice-to-haves and dealbreakers, for example experience, tools, certifications and languages.
  - Each criterion is marked met, partially met, not met or unknown, with reasoning. The score is out of 100.
  - Auto-advance and auto-disqualify can be toggled at account, job or candidate level. Auto-disqualify is off by default.
  - "Candidates always know they are talking to an AI" (this cannot be removed).
  - Every score and action is logged.
  - Starting or stopping the Agent needs the "Edit job" and "Manage Agent actions" permissions. — [Help: Getting started with the Workable Agent](https://help.workable.com/hc/en-us/articles/41050763193623-Getting-started-with-the-Workable-Agent)
- **Reported**: Changing the ICP re-evaluates recent candidates. You can "pause the Agent, override any decision". GA was 16 June 2026 — [Workable blog: Agent GA](https://resources.workable.com/workable-agent-ga)
- **Verified**: AI features included in plans (from [Features](https://www.workable.com/features)):
  - "AI job description generator"
  - "AI interview question generator"
  - "Personalized email creator"
  - "AI candidate sourcing"
  - "Resurface candidates"
  - "Intelligent social targeting"
  - "AI-assisted applicant screening" ("semantic analysis to see skill/experience matches"; "Included with all plans")
  - "AI-powered candidate screening" ("AI-generated summaries ... match scores and requirement checklists")
  - "Intelligent resume parsing"
  - "Real-time salary estimator" ("additional cost applies")
  - "Workable Assistant" ("expert HR insights and guidance")
- **Verified**: "Explainable candidate scoring: Each match score includes a stated reason. Protected characteristics are excluded from scoring by design, and every Agent action is logged" — [Features](https://www.workable.com/features)
- **Reported**: The AI subprocessors are OpenAI and Microsoft Azure (model inference), LangChain (orchestration and monitoring) and Google Gemini (CV parsing). Anthropic is not listed — [Subprocessors](https://www.workable.com/subprocessors) (updated 18 Jun 2026)
- **Verified**: "Bring your own AI ... Use it headless, as a pure system of record ... MCP-native ... Point Claude, ChatGPT or your own agent at it - same endpoints, same permissions" — [Home](https://www.workable.com/)
- **Verified**: "Forbes Advisor named Workable the Best AI-Powered Recruiting Platform for 2025" — [Workable AI](https://www.workable.com/workable-ai)

### Inferences
- **Assumption**: The credit model (1 evaluation, 2 per sourced profile, 10 per chat) prices AI per candidate action, not per seat. It is a usable template for Marthire's AI monetization, which matters where USD seat prices are hard to sell.
- **Assumption**: The compliance language is aimed at the EU AI Act and US rules. Nothing addresses African AI or data-protection regimes, which is a positioning opening for Marthire.

### Gaps
- No mention of NYC Local Law 144 bias audits.
- No information on which languages the Agent can screen or chat in.

---

## 12. HR add-ons beyond recruiting and how they connect

### Takeaway
Every plan bundles an HR package with recruiting: HRIS, onboarding, time off, time tracking, document e-signatures and payroll preparation. Performance and Engagement is a $39/mo add-on on Standard and included on Premier and up. Workable pitches "the context captured at hiring carries straight through", from hire to employee record.

### Cited Findings
- **Verified**: The HR column in every plan includes:
  - "HR information system"
  - "Employee onboarding"
  - "Time off management"
  - "Time tracking"
  - "E-signatures for company files"
  - "Payroll preparation"
  - "Payroll integrations"

  "Performance & Engagement" is +$39/mo on Standard and included on Premier and Enterprise. Also in all plans: "Self-service employee profiles", "Searchable company files", "Employee directory" and "Org chart" — [Pricing](https://www.workable.com/pricing)
- **Verified**: HR detail:
  - Onboarding: an onboarding portal, role-specific templates, tasks for new hires, managers and admins, and a progress dashboard.
  - Records: conditional-logic profile templates, self-service changes with approvals, and an automated org chart.
  - Time and leave: work schedules, accrual policies, holiday import and shift management.
  - Performance: review forms and cycles, self and manager reviews ("soon" 360), and anonymous engagement surveys.
  - Payroll: "ADP Workforce Now and Xero" integrations, multi-country payroll templates, and export to any provider. — [Features](https://www.workable.com/features)
- **Verified**: "A full HR platform on the same system that hired them ... The context captured at hiring carries straight through." The homepage separately says "Full 360° performance reviews and review meetings included", which is inconsistent with the features page's "soon ... 360-degree feedback" — [Home](https://www.workable.com/); [Features](https://www.workable.com/features)
- **Reported**: HR roles in the permissions model: HR Admin, HRIS Standard and Restricted, Line manager and Employee — [Help: Permissions glossary](https://help.workable.com/hc/en-us/articles/37342331020567-Permissions-glossary)
- **Reported**: Mobile app: when employee management is on, there is an Employees page, "Your time off" and HR to-dos — [Help: Mobile dashboard](https://help.workable.com/hc/en-us/articles/360039694933)

### Gaps
- The exact candidate-to-employee conversion flow (fields mapped at Hired) was not documented on the pages I reached.

---

## 13. Integrations and API

### Takeaway
There is a public REST API (workable.readme.io) with OAuth or API tokens and webhook "subscriptions" filtered by job and stage. A partner API program covers sourcing, assessments, video, background checks and HRIS. As of 2026 there is also an MCP server with 94 tools covering recruiting and HR. Workable claims "270+ partners and integrations".

### Cited Findings
- **Verified**: "270+ partners and integrations". The same page elsewhere says "We integrate with 70+ recruiting and HR tools", so the figures are inconsistent — [Features](https://www.workable.com/features)
- **Verified**: Integrations named in all plans:
  - LinkedIn RSC
  - Apply with LinkedIn
  - Indeed Easy Apply
  - Gmail/365 calendar and email
  - Zoom, Teams and Meet
  - Background check integration
  - "API access"
  - "Data export capabilities" — [Pricing](https://www.workable.com/pricing)
- **Verified**: Developer page:
  - Users can "show jobs on your website, get data from your Workable account, or bring in candidates from other systems".
  - The partner program offers "deeper API access" in Sourcing, Assessments, Video interviews, Background checks, and HRIS and new-hire onboarding. — [Developers](https://www.workable.com/developers)
- **Reported**: Workable MCP server:
  - 94 tools covering jobs, candidates, offers, requisitions, pipeline stages, events, employees, departments, legal entities, time off, time tracking and performance reviews.
  - Streamable HTTP. OAuth2 with Dynamic Client Registration.
  - Every call is scoped to the authenticated member's permissions.
  - Role identifiers include `ats.*`, `hris.*` and `workable.superadmin`.
  - Page updated 2 Dec 2026. — [Workable MCP server docs](https://workable.readme.io/reference/workable-mcp-server)
- **Reported (snippet)**: Webhooks are created through `/subscriptions`. They need the `r_candidates` or `r_employees` scope. For recruiting events, `job_shortcode` and `stage_slug` are required when args are present (empty strings mean all) — [Workable API: webhook subscriptions](https://workable.readme.io/reference/webhook-subscriptions-candidates-employees)
- **Reported**: The "Manage API tokens" permission is a Company-level permission — [Help: Permissions glossary](https://help.workable.com/hc/en-us/articles/37342331020567-Permissions-glossary)
- **Reported (snippet)**: There is a Zapier integration with an "Updated Candidate Stage" trigger — [Zapier](https://zapier.com/apps/Workable/integrations)
- **Verified**: "BI-data link: Connect Workable data to your organization's BI tools" — [Features](https://www.workable.com/features)

### Gaps
- API rate limits and the full endpoint list were not captured. The partner directory (partners.workable.com) was not crawled.

---

## 14. Plans and pricing

### Takeaway
There are three plans: Standard, Premier and Enterprise. Each price bundles Recruiting and HR. Price depends on company **employee count** (a selector with 9 brackets from 1–20 to 1000+). Jobs are not charged for ("Unlimited active jobs, subject to fair usage"). Prices are shown only in USD. At the default 1–20 bracket the prices are:

| Plan | Monthly price | Annual price | Billing |
|---|---|---|---|
| Standard | $299/mo | $3,588/yr | Monthly or annual |
| Premier | $599/mo | $7,188/yr | Annual only |
| Enterprise | $719/mo | $8,628/yr | Annual only |

AI Agent usage is billed separately in credits.

### Cited Findings
- **Verified**: The pricing headline is "Fair, transparent, pricing for your complete Recruiting and HR solution". The selector asks "How many employees do you have?" with brackets 1-20, 21-50, 51-100, 101-200, 201-400, 401-600, 601-800, 801-1000 and 1000+ — [Pricing](https://www.workable.com/pricing)
- **Verified**: Plan prices:
  - Standard: $299/month, $3,588/year, with a MONTHLY or "ANNUALLY - SAVE 20%" toggle.
  - Premier: $599/month, $7,188/year, "PAY ANNUALLY".
  - Enterprise: $719/month, $8,628/year, "PAY ANNUALLY".
  - Each card says "BUNDLE RECRUITING AND HR TO SAVE UP TO 20%". — [Pricing](https://www.workable.com/pricing); `workable-pricing-1_20.png`
- **Verified**: What differs between plans (from the screenshot):
  - **Standard**: Hiring plan, 9 native language options, Custom report builder and Additional permission sets are all greyed out. Texting (+$89/mo), Video interviews (+$109/mo) and Assessments (+$59/mo) are add-ons.
  - **Premier**: adds Hiring plan and 9 languages. Includes Texting, Video interviews, Assessments and Referrals.
  - **Enterprise**: adds Custom report builder and Additional permission sets.
  - All plans: Job Brief Agent included, 3,000 AI credits, and Sourcing, Screening and Engagement Agents on credits. — [Pricing](https://www.workable.com/pricing); `workable-pricing-1_20.png`
- **Verified**: "Features available in all plans" includes:
  - job board distribution (200+)
  - careers page builder
  - 400M+ profiles
  - Talent CRM
  - self-scheduling
  - two-way calendar sync
  - interview kits
  - mobile app
  - department hierarchy
  - e-signatures
  - background check integration
  - advanced access controls
  - full reporting suite
  - GDPR automation tools
  - candidate surveys
  - data retention rules
  - custom pipelines
  - automated actions
  - API access
  - EEO/OFCCP/CCPA compliance

  HR equivalents in all plans include multi-entity and multi-currency support — [Pricing](https://www.workable.com/pricing)
- **Verified**: "Single sign-on support" and "Priority support" appear under "Advanced features & services" on the plan cards. The text dump does not show which plans have them greyed out — [Pricing](https://www.workable.com/pricing)
- **Reported**: The Standard plan gets limited free premium-tool use: 5 video interviews, 5 assessments and 5 text conversations a month on monthly billing, or 20 on annual — [Help: Free limited access to premium tools](https://help.workable.com/hc/en-us/articles/4403905583511)
- **Reported**: Language Kit allows 1 extra language on Standard and up to all 9 on Premier and Enterprise — [Help: Enabling Language Kit](https://help.workable.com/hc/en-us/articles/360042637494-Enabling-Language-Kit)
- **Reported (history)**: In Jan/Feb 2022 Workable introduced "simplified plans and transparent pricing" with a "Pay As You Go" option and self-checkout ([Workable blog, 2022](https://resources.workable.com/backstage-at-workable/introducing-simplified-plans-and-transparent-pricing)). The current page shows no pay-per-job option. **This is older and has changed.**
- **Third-party**: Capterra lists $299/$599/$719, which matches the page — [Capterra](https://www.capterra.com/p/130175/Workable/reviews/SoftwareAdvice___324261/)

### Inferences
- **Assumption**: $299/mo was shown with the annual toggle active at the 1–20 bracket. The true month-to-month Standard price may be higher, since the toggle says annual saves 20%.
- **Assumption**: The cheapest annual commitment is about $3.6k/year. That is a high entry point for small African SMEs, so a local-currency, lower-tier or pay-per-job model is a clear opening for Marthire.

### Gaps
- **I could not capture prices per employee bracket.** The Playwright click on other brackets did not change the displayed prices, and later reloads timed out, probably because of rate limiting. A static fetch of the page showed only the default figures, so the scaling curve is unknown.
- It is unclear whether the shown price assumes both the Recruiting and HR toggles are on. Each card has a Recruiting toggle, and the HR toggle state was not confirmed.
- No non-USD currencies are shown.

---

## 15. Navigation and information architecture (job-centric vs candidate-centric), mobile app

### Takeaway
The desktop app has a personalized dashboard (the "W" logo), a main navigation bar with Jobs and Candidates (People Search moved into Candidates), and a black top toolbar with icons for Agenda (calendar), Reports (pie chart) and Inbox. Settings, Switch company and Hiring Plan sit under the user icon menu. Organization is job-centric: pipelines, profiles and hiring teams are all per job, with a cross-job Candidates view. iOS and Android apps cover hiring and HR approvals.

### Cited Findings
- **Reported**: Dashboard widgets are "Today", "To-dos", "Jobs", "Onboarding (if using)" and "Time off (if using)", "Tailored by role". "Just clicking the 'W' logo in Workable will bring up the personalized dashboard" (May 2025) — [Workable blog: dynamic dashboard](https://resources.workable.com/backstage-at-workable/introducing-the-dynamic-user-dashboard-your-new-workable-homepage/)
- **Reported (snippet)**: Navigation-bar options "adapt dynamically to suit the user's permission in Recruiting and Employee management". People Search moved to the "Candidates" page. To return to Jobs, "click on Jobs in the main navigation bar" — [Help result](https://help.workable.com/hc/en-us/articles/360037886173); [Workable blog](https://resources.workable.com/backstage/an-easier-way-to-manage-hiring)
- **Reported (snippet)**: The Agenda is reached by the calendar icon in the black toolbar at the top of the screen — [Help result](https://help.workable.com/hc/en-us/articles/115012304987)
- **Third-party (snippet)**: Reports are reached through the "pie chart icon in the navigation bar" — [Comparably FAQ](https://www.comparably.com/companies/workable/faqs)
- **Reported**: Settings live under the user icon: "Visit your user icon in the upper right of Workable → Settings → Hiring Plan". "Switch company" is in the same menu — [Help: Hiring Plan settings](https://help.workable.com/hc/en-us/articles/360013097254); [Help: multiple companies](https://help.workable.com/hc/en-us/articles/115011888747)
- **Reported**: The job editor has tabs including "Find Candidates" (job boards and sourcing) and "Workflow" (pipeline stages and stage tools) — [Help: job statuses](https://help.workable.com/hc/en-us/articles/115011883727); [Help: premium tools](https://help.workable.com/hc/en-us/articles/4403905583511)
- **Reported**: Mobile app:
  - Recruiting home has "Search", "To-dos" (approve or sign offers, requisitions), "Today" (interviews), "Jobs" and "Candidates" (new, unread, recent).
  - Bottom navigation: Home, Inbox, Settings.
  - HR home has team view, to-dos, today and "Your time off". "Employees" is in the bottom nav on iOS or the drawer on Android.
  - Job creation is available on mobile. — [Help: Mobile dashboard overview](https://help.workable.com/hc/en-us/articles/360039694933); [Help: jobs in mobile apps](https://help.workable.com/hc/en-us/articles/7214481833111)
- **Verified**: "Top-rated mobile app" is in all plans. "Available for iOS and Android" — [Pricing](https://www.workable.com/pricing); [Features](https://www.workable.com/features). App Store and Google Play links (`com.workable.ats`) are in the site footer — [Home](https://www.workable.com/)
- **Third-party**: Some G2 reviewers call the mobile app underdeveloped and mention hidden menus and a learning curve (search-snippet summary) — [G2](https://www.g2.com/products/workable/reviews)

### Inferences
- **Assumption**: The likely top-level desktop IA is Dashboard · Jobs · Candidates · (Hiring Plan) · Reports · Agenda · Inbox · Employees/HR (if enabled) · Settings via the user menu. I could not see a logged-in screenshot, so treat this as a reconstruction from help text.

### Gaps
- No public screenshot of the current desktop navigation bar.

---

## 16. Positioning and differentiation

### Takeaway
Workable positions itself as an "agentic" all-in-one recruiting and HR platform for companies "of all sizes". In practice it targets SMB and mid-market: employee-based pricing up to 1000+, fast time-to-value and ease of use. It is headquartered across Boston, Athens and London, and claims 35,000+ companies.

### Cited Findings
- **Verified**: Claimed figures:
  - "35,000+ companies", "400M people", "2.1M hires", "100+ countries", "98% satisfaction".
  - "Workable is a perfect fit for any company that cares about time-to-value and ease-of-use, who wants something that's fast to implement, easy to adopt, and doesn't require an hour-long training session".
  - Offices are in Boston, Athens and London, with people in Greece, the US, the UK, Singapore and Australia. — [About](https://www.workable.com/about)
- **Verified**: Customer stories:
  - Hugging Face: 50→220 employees, "Zero external recruiters".
  - PeakMade: "180% increase in applicants".
  - Elite Construction: cost per hire "$3.4k → $2k".
  - Also Valard, Hoffman Bros., HCL, Coral Casino, Pharmacy 2U and Gould & Ratner LLP.

  Awards: "Forbes Advisor Best AI-Powered Recruiting Platform 2025", "LinkedIn Platinum ATS Partner 2026", "Indeed Platinum ATS Partner 2026". The page shows review-site ratings of 4.6–4.8/5 but does not name the platforms — [Customers](https://www.workable.com/customers)
- **Verified**: Industry verticals in the navigation: Construction & Engineering, Healthcare Services, Professional Services, Real Estate & Property Services and Technology — [Home links](https://www.workable.com/)
- **Verified**: Security certifications: ISO/IEC 27001, ISO/IEC 27017, SOC 2 Type II and SOC 3. Workable also cites "annual scoped technical assessments" by Google, LinkedIn, ADP and Zoom — [Security](https://www.workable.com/security)
- **Third-party (snippet)**: G2 shows about 4.4/5 across about 705 reviews. Praise: clean UI, customizable workflows, value for money. Complaints: reporting, paid support, mobile — [G2](https://www.g2.com/products/workable/reviews)

### Inferences
- **Assumption**: The differentiators are breadth (ATS, sourcing database, HR and AI in one bundle), the large job-board network and LinkedIn/Indeed partner status, and now the native agent. Its weak spots for emerging markets are USD pricing, US hosting and limited local channels.

### Gaps
- No public revenue or customer split by region. No disclosed African customer count.

---

## 17. Africa-specific relevance: regions, currencies, local boards, data residency, GDPR tools

### Takeaway
Workable has no Africa-specific offering that I could find. Data is hosted in the US East region with no regional residency option. Prices are USD-only. SMS covers only 6 African countries, and Nigeria, Kenya, Ghana, Egypt and Morocco are not among them. The 9 candidate-facing languages include French and Portuguese but no Arabic, Swahili, Amharic, Hausa, Yoruba or Zulu. Compliance tooling is built around GDPR, CCPA and EEO/OFCCP.

### Cited Findings
- **Reported**: Hosting: AWS "US East", Google Cloud "US East" and MongoDB "US East". AI inference runs on OpenAI and Azure (location not stated). No EU or other regional hosting option is mentioned (updated 18 Jun 2026) — [Subprocessors](https://www.workable.com/subprocessors)
- **Reported (snippet)**: Workable's security document says it performs "Transfer Impact Assessments before we transfer any data outside the EU/UK" — [Security PDF](https://www.workable.com/static/downloads/security.pdf?1.5)
- **Verified**: GDPR tooling: "Workable automates privacy policy distribution, data retention, and candidate data deletion requests". Also CCPA, EEO and OFCCP — [Security](https://www.workable.com/security). "GDPR automation tools" and "Candidate data retention rules" are in all plans — [Pricing](https://www.workable.com/pricing)
- **Reported**: SMS-supported African countries are Angola, Botswana, Namibia, Seychelles, South Africa and Swaziland, all sending from a generated number. Nigeria, Kenya, Ghana, Egypt and Morocco are not on the list. Messages support English and Greek — [Help: texting supported countries](https://help.workable.com/hc/en-us/articles/360050039753) (country list read through a fetch summary; spot-check before quoting externally)
- **Reported**: Language Kit languages: Danish, Dutch, French, French (Canada), German, Greek, Portuguese, Spanish and Spanish (Latin America). The candidate experience is translated, but offer documents and custom templates must be written per language — [Help: Enabling Language Kit](https://help.workable.com/hc/en-us/articles/360042637494-Enabling-Language-Kit)
- **Verified**: Only "$" prices appear on the pricing page. Within the product, "Multi-currency support: Handle multiple currencies for employee and candidate profile fields". Requisition salary fields include currency — [Pricing](https://www.workable.com/pricing); [Features](https://www.workable.com/features); [Help: Hiring Plan settings](https://help.workable.com/hc/en-us/articles/360013097254)
- **Verified**: Boards reach "over 100 countries" — [Home](https://www.workable.com/)
- **Reported (snippet)**: Premium boards shown depend on the job's country — [Help result](https://help.workable.com/hc/en-us/articles/115012441868)
- **Not found**: A targeted search found **no source confirming** Workable integration with African boards such as Jobberman (NG), BrighterMonday (KE), Careers24 (ZA) or MyJobMag — [search results, e.g. Manatal on SA boards](https://manatal.com/blog/free-job-posting-sites-south-africa)
- **Verified**: Phone support numbers cover "Americas" and "Europe & Rest of World" only (a UK number) — [Home footer](https://www.workable.com/)

### Inferences
- **Assumption**: For African employers and international organizations hiring in Africa, Workable's gaps are local data residency (NDPR/NDPA in Nigeria, POPIA in South Africa, Kenya's DPA), local currency, SMS and WhatsApp in the biggest markets, local boards, and local languages. Marthire can lead on these, while matching Workable's core ATS patterns: per-job pipelines with stage types, requisition approvals, role-scoped hiring teams, and AI screening with explainable scores.
- **Assumption**: Some African employers do use Workable-hosted careers pages on apply.workable.com (another researcher captured one in this review's screens folder). Workable is therefore a real incumbent in African tech and startup hiring despite having no localization.

### Gaps
- I found no statement from Workable on NDPR/NDPA, POPIA or Kenya DPA compliance, or on African data residency.
- I found no confirmed list of African job boards in Workable's network.

---

## 18. Candidate side (brief note; covered in depth by another researcher)

### Takeaway
Candidates apply through mobile-friendly forms on each company's apply.workable.com careers page or on job boards. Apply options include resume auto-fill, Apply with LinkedIn and Indeed Easy Apply, and forms can appear in up to 9 languages. Candidates can self-schedule and reschedule interviews, and they can browse "Jobs by Workable" (jobs.workable.com). When the Agent chats with them, they are always told it is an AI.

### Cited Findings
- **Verified**: "Mobile-friendly applications", "Auto-fill resume applications", "Apply with LinkedIn", "Indeed Easy Apply" — [Pricing](https://www.workable.com/pricing). The "Search for jobs" link goes to jobs.workable.com — [Home links](https://www.workable.com/)
- **Reported**: "Candidates always know they are talking to an AI" — [Help: Getting started with the Agent](https://help.workable.com/hc/en-us/articles/41050763193623-Getting-started-with-the-Workable-Agent)
- **Reported**: A candidate who was sourced and then applies receives a "Verify your application" email — [Help: duplicates](https://help.workable.com/hc/en-us/articles/115013695147)

### Gaps
- Out of scope; see the candidate-side researcher's notes.
