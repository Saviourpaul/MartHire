# Greenhouse (greenhouse.com): employer/recruiter-side product profile, for the Marthire competitive benchmark

Research date: 14 December 2026. Evidence labels: **[Verified]** means seen directly on the live page or in a Playwright capture or screenshot taken on 2026-12-14. **[Reported]** means Greenhouse's own docs or press releases describe it, read via fetch or search snippet (not seen working in the product). **[Third-party]** means a non-Greenhouse source. **[Assumption]** appears only under Inferences. Help-centre "last updated" dates are given where they were visible. Anything older than 2025 is flagged as possibly stale.

Screenshots saved to `docs/research_notes/Recruitment platform competitive review/screens/`:
- `greenhouse-home.png`, `greenhouse-pricing.png`, `greenhouse-pricing-all-features.png` (the header of the comparison modal only; the full matrix was taken from the DOM, see Plans and Pricing)
- `greenhouse-ats.png`, `greenhouse-ai-recruiting.png`, `greenhouse-voice-ai.png`, `greenhouse-sourcing.png`, `greenhouse-real-talent.png`, `greenhouse-integrations-marketplace.png`

No login, demo request or form submission was made. greenhouse.com started resetting or refusing connections after about 15 page loads, so later pages were read through help-centre fetches and searches.

---

## 1. Structured hiring: job kickoff, interview plan, attributes/focus attributes, scorecards, interview kits, and how they tie together per job

### Takeaway
Greenhouse's structured hiring builds a per-job chain of objects. A kickoff meeting or form defines success for the role. The scorecard turns that into 3–4 categories of attributes. The interview plan (stages, then interviews) gives each interview a subset of "focus attributes" plus questions, packaged as an interview kit. Interviewers submit scorecards against those attributes, with reminders. A roundup/debrief meeting then decides from the scorecard evidence. In 2026 AI was layered onto every link of this chain: kickoff agent, attribute and question suggestions, Notetaker mapped to scorecard questions, and scorecard summaries.

### Cited Findings
- **[Reported]** Greenhouse's methodology has five steps: (1) a job kickoff meeting where the hiring manager, recruiter and coordinator agree the ideal candidate, the skills and traits needed, and team roles (Greenhouse supplies a worksheet and a "job kickoff" feature under the Job Setup tab); (2) scorecard creation; (3) interview scheduling; (4) agreed scorecard-submission expectations; (5) a roundup meeting. Article last updated 5 June 2024. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide)
- **[Reported]** Recommended scorecard build: create the job, ideally by copying a template job. Configure 3–4 categories, each grouping related attributes, with no more than 5–6 attributes per category. Assign focus attributes so each interviewer knows what their interview covers. Write custom questions tied to the focus attributes; questions can be linked directly to them. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide)
- **[Reported]** Rather than every interviewer covering every attribute, each interview focuses on a subset. Choosing focus attributes on the scorecard ensures every attribute is covered somewhere in the process. Inside the kit, focus attributes appear at the top of the list, highlighted in yellow. — [Focus attributes on scorecards](https://support.greenhouse.io/hc/en-us/articles/360018399451-Focus-Attributes-on-Scorecards); [Interview kit overview](https://support.greenhouse.io/hc/en-us/articles/115002226746-Interview-kit-overview)
- **[Reported]** Greenhouse's own research says configuring focus attributes raises scorecard comparability by an estimated 31–38% (Dice similarity). This is vendor research. — [How Focus Attributes improve comparability](https://www.greenhouse.com/de/guidance/how-focus-attributes-improve-comparability-of-interview-scorecards)
- **[Reported]** An interview kit holds interview instructions, interview questions, the candidate's resume and the scorecard. Its three main elements are focus attributes, interview questions and interview prep. — [Interviewer guide: interview kits](https://support.greenhouse.io/hc/en-us/articles/115002226826-Use-interview-kits-)
- **[Reported]** An interview plan is made of stages, and each stage holds one or more interviews. Each interview can carry a scorecard and an interview kit, edited with "Edit interview". The plan also covers the planning side of hiring (focus attributes, kits) so every candidate for a job is judged on the same criteria. Last updated 8 December 2026. The feature is available on the new tiers (Core/Plus/Pro) and the legacy tiers (Essential/Advanced/Expert). — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview)
- **[Reported]** Scorecards are configured during job setup, where attributes are added and categorised and the attributes to focus on at the candidate roundup are chosen. — [Scorecard overview](https://support.greenhouse.io/hc/en-us/articles/4414777492891-Scorecard-overview)
- **[Reported]** Submission norms: within one business day. An automatic reminder fires one hour after each interview ends, and further automatic or manual reminders can be configured. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide)
- **[Reported]** The roundup is a 30–60 minute meeting that reviews scorecard data candidate by candidate. It decides who gets an offer, the actions needed to make it, and the lessons learned. Teams are told to anchor on attributes rather than gut feel and to ask for specific examples. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide)
- **[Reported]** Job kickoff form: the hiring manager fills it in and the recruiter approves or denies the answers. Approved answers (for example, job title) sync back to the job. — [Job kickoff form setup](https://support.greenhouse.io/hc/en-us/articles/4416516361499-Job-kickoff-form-setup) (search snippet)
- **[Verified]** AI was announced on 10 June 2026 at each link of the chain. Job Kickoff Agent "turns kickoff notes, documents, and pasted text into a structured job setup" (expected Q3 2026). Greenhouse Notetaker's AI notes "map directly to scorecard questions" (expected mid-July 2026). Candidate Insights Agent gives source-linked answers from scorecards, notes and activity for debrief prep (expected Q3 2026). — [Press release, 10 Jun 2026](https://www.greenhouse.com/newsroom/greenhouse-launches-new-ai-capabilities-built-to-strengthen-structured-hiring-not-shortcut-it)
- **[Verified]** The pricing matrix lists "Scorecard attribute suggestions", "Interview question suggestions" and "Job post description suggestions" on all three tiers (Core, Plus, Pro). — [Pricing, "See all features"](https://www.greenhouse.com/pricing)
- **[Verified]** The ATS page describes "built-in interview kits and scorecards" that help "assess candidates against shared criteria, so hiring decisions are grounded in evidence rather than gut feel". It also promotes "Automated hiring plans – Generate structured interview stages, questions and scorecard attributes for every interviewer". — [ATS page](https://www.greenhouse.com/ats); [AI recruiting page](https://www.greenhouse.com/ai-recruiting)
- **[Verified]** "Strong Yes" is listed among Greenhouse's trademarks in the site footer. It is the top value of Greenhouse's scorecard recommendation scale. — [Pricing page footer](https://www.greenhouse.com/pricing)

### Inferences
- **[Assumption]** The object chain is Job → Hiring team → Scorecard (Categories → Attributes) → Interview plan (Stages → Interviews) → per-Interview {focus attributes, questions, kit} → Scorecard submissions → Roundup decision → Offer → Hired (closes the opening). This is a useful reference data model for Marthire's "structured evaluation" module.
- **[Assumption]** Greenhouse's 2026 AI strategy explicitly anchors AI outputs to these structured objects (notes mapped to scorecard questions, attribute generation). That makes structured hiring the moat rather than a checklist feature. Marthire could adopt the same principle: AI may draft and summarise, but always against recruiter-defined criteria.
- **[Assumption]** The full scorecard rating scale (attribute-level ratings plus an overall recommendation ranging from "Definitely Not" to "Strong Yes") is believed to be a 4–5 point scale with icons. Only "Strong Yes" was verified (as a trademark).

### Gaps
- The exact current scorecard rating scale and its labels were not confirmed from a primary page.
- No public screenshot of the in-app interview kit or scorecard UI was captured. All product imagery on the marketing pages is stylised.

---

## 2. Org setup and onboarding: implementation, departments/offices, custom fields, user permissions, and job-level vs global permissions

### Takeaway
There are three global permission levels: Basic, Job Admin and Site Admin. Job Admin is granted per job and carries a sub-level (Standard, Private or a Custom level). On top of the level sit toggled "user-specific permissions", org-wide "permission policies" and per-job "hiring team roles" (Recruiter, Coordinator, Sourcer, Hiring Manager). "Interviewer" is not a permission level. Departments and offices drive default approvals and candidate-facing settings. Implementation is guided by Greenhouse staff using a published curriculum, and no official duration is published.

### Cited Findings
- **[Reported]** "Every user… is assigned to one of three user permission levels: Basic, Job Admin or Site Admin." Basic is the most limited. Site Admin has the highest access and can change org-wide configuration, but "even Site Admin users do not automatically have access to all data". Last updated 30 January 2026. — [Understanding permissions](https://support.greenhouse.io/hc/en-us/articles/14447612457627-Understanding-permissions-in-Greenhouse-Recruiting)
- **[Reported]** Job Admin has sub-levels: Standard and Private come preconfigured, and Custom is fully customisable. All Job Admins share default abilities (for example, viewing the job dashboard). User-specific permissions are add-on toggles whose options depend on the level; Basic users have none. Developer permissions can be granted at any level. — [Understanding permissions](https://support.greenhouse.io/hc/en-us/articles/14447612457627-Understanding-permissions-in-Greenhouse-Recruiting)
- **[Reported, conflicting tier names]** On who can customise Job Admin levels, the January 2026 article says "Advanced or Pro" (mixing a legacy and a new tier name). A search snippet of a related article says "Plus or Pro". — [Understanding permissions](https://support.greenhouse.io/hc/en-us/articles/14447612457627-Understanding-permissions-in-Greenhouse-Recruiting); [Job Admin levels and permissions](https://support.greenhouse.io/hc/en-us/articles/360039518131-Job-Admin-levels-and-permissions) (search snippet)
- **[Verified]** The pricing matrix shows "Granular user permissions" and "Create & manage interviewer groups" on all tiers. "Automated user management" (assumed SCIM) is Plus and Pro only. — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Reported]** Permissions differ from hiring team roles. Permissions set general access: Basic, Job Admin (set per job) or Site Admin. Hiring team roles set per-job responsibilities (Recruiter, Coordinator, Sourcer, Hiring Manager), which drive duties such as scheduling, application review and scorecard reminders. A user must have access to a job before receiving a role on it. Last updated 22 August 2024. — [Common Greenhouse definitions](https://support.greenhouse.io/hc/en-us/articles/115002277586-Common-Greenhouse-definitions)
- **[Reported]** A user cannot join a Hiring Team unless they are a Job Admin or Site Admin. — [Permissions cheat sheet](https://support.greenhouse.io/hc/en-us/articles/13654486426011-Permissions-cheat-sheet) (search snippet)
- **[Reported]** Privacy can be granular: individual fields (for example, salary) can be marked private, or whole candidate profiles can be private, each governed by separate permissions. — [Common Greenhouse definitions](https://support.greenhouse.io/hc/en-us/articles/115002277586-Common-Greenhouse-definitions)
- **[Reported]** Permission policies are org-wide toggles under Configure. Examples: making rejection reasons required; allowing Job Admins to copy Greenhouse default stages (on by default; when off, Job Admins can only copy stages from jobs they can access). — [Permission policies overview](https://support.greenhouse.io/hc/en-us/articles/115002226606-Permission-policies-overview); [Allow job admins to copy default stages](https://support.greenhouse.io/hc/en-us/articles/360000233411-Permission-policy-Allow-job-admins-to-copy-Greenhouse-default-stages)
- **[Reported]** Approvers can be assigned by office or by department. Site Admins can create and override default approval flows. — [One-stage vs two-stage job approvals](https://support.greenhouse.io/hc/en-us/articles/360025756071) (last updated 30 November 2026)
- **[Reported]** Each job uses its department's MyGreenhouse candidate-facing stages by default, which can be customised per job. — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview)
- **[Verified]** The matrix lists custom fields (all tiers), "Bulk edit jobs & fields" (all), "Dependent custom fields" (Plus/Pro), "API-only job custom fields" (Plus/Pro), and "Configurable session time-outs", "Configurable restricted file settings" and "Application limits" (Pro only). — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Reported]** Admins configure which steps appear when a job is created (for example, hiring team, interview plan, approvals) through Configure → Job Setup Flow. — [Configure Job Setup Flow](https://support.greenhouse.io/hc/en-us/articles/204923599-Configure-Job-Setup-Flow) (search snippet)
- **[Reported]** The implementation curriculum on learn.greenhouse.io is a 7-chapter "Implementation path" ending in an "Implementation wrap-up" working session. The help centre has "Getting started with implementation" and "Rolling out Greenhouse at your company" guides. — [Implementation wrap-up (7 of 7)](https://learn.greenhouse.io/implementation-wrap-up); [Getting started with implementation](https://support.greenhouse.io/hc/en-us/articles/8976662447515-Getting-started-with-implementation); [Rolling out Greenhouse](https://support.greenhouse.io/hc/en-us/articles/21216751399579-Rolling-out-Greenhouse-at-your-company)
- **[Reported]** One customer story says an implementation "typically expected to take 15 weeks" for a company of KeepTruckin's size was accelerated into "just a few weeks". This is an older, undated story and may be stale. — [KeepTruckin customer story](https://www.greenhouse.com/customer-stories/greenhouse-helps-keeptruckin-manage-the-road-to-rapid-growth)
- **[Verified]** The pricing page promises "personalized guidance and support" and "24/7 resources and guidance". — [Compare page](https://www.greenhouse.com/compare)

### Inferences
- **[Assumption]** Interviewers who only conduct interviews are typically set up as Job Admins with a restricted ("Private" or custom) level on the relevant jobs, or as Basic users who reach kits through calendar invite links. Greenhouse docs reference "Job Admin / Interviewer users", but the exact recommended setup for interview-only users was not confirmed.
- **[Assumption]** For Marthire, the main design lesson is a three-layer model: (1) a global role, (2) per-job access with a reusable permission profile, and (3) per-job responsibilities (hiring team roles) that drive tasks and reminders. Org-wide policies form a fourth layer. This maps cleanly onto policy-based authorisation rather than inline role checks.

### Gaps
- No full current matrix of what Basic users can do (for example, whether they can submit scorecards for assigned interviews) was retrieved.
- Departments and offices setup articles (hierarchy depth, whether they are tree-structured) were not fetched.
- No official implementation duration or price for implementation services was found. Professional-services packaging is not published.

---

## 3. Jobs: templates, requisitions/openings, approvals, jobs vs job posts, job boards, internal job board

### Takeaway
A **job** is the internal container (hiring team, interview plan, scorecard, openings, approvals). A **job post** is a separate public-facing advert attached to a job and published to one board. A job has one Requisition ID and many Openings, each with its own Opening ID and open/close dates. Approvals are one-stage (approve to open) or two-stage (approve to recruit, then approve again before an offer can be generated). Greenhouse hosts the external career board and an internal job board, posts free to many aggregators, and routes paid ads through partners.

### Cited Findings
- **[Reported]** Jobs are created by copying a template job. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide)
- **[Reported]** "A job has one unique Requisition ID… a job can also have several openings, and each opening can have its own Opening ID with separate open and close dates." For example, one job hiring three people has one Req ID and three Opening IDs. — [Common Greenhouse definitions](https://support.greenhouse.io/hc/en-us/articles/115002277586-Common-Greenhouse-definitions)
- **[Reported]** Job approval states and flow, last updated 30 November 2026:
  - Under an approval flow, a new job starts in **Draft**.
  - **One-stage:** after the final approver, the job opens with no restrictions. Candidates can be hired immediately, and edits to Department, Openings or Custom Fields never trigger re-approval.
  - **Two-stage:** stage 1 opens the job as "**Open (Approval Pending)**". A stage-2 approval is required before an offer can be generated. Major edits after stage 2 restart stage-2 approval.
  - Approvers can be sequential or parallel, and assigned by office or department.
  - Two-stage is recommended for organisations that treat openings as their system of record.
  — [One-stage vs two-stage job approvals](https://support.greenhouse.io/hc/en-us/articles/360025756071)
- **[Verified]** "Job & offer approvals" are included on all tiers. — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Reported]** Admins can set up three approval workflow types. A newly created default job approval flow cannot be added to existing jobs in-app, whereas default offer approvals can. — [Configure one-stage job approvals](https://support.greenhouse.io/hc/en-us/articles/360025478652-Configure-one-stage-job-approvals) (search snippet)
- **[Reported]** Each job post can go to only one external board, but posts can be duplicated and sent to other boards. The configuration area was renamed "Job Boards & Posts". — [Create a new job board](https://support.greenhouse.io/hc/en-us/articles/360062032092-Create-a-new-job-board) (search snippet); [Redesign overview](https://support.greenhouse.io/hc/en-us/articles/6013087071643-Redesign-overview)
- **[Reported]** The internal job board, for employees, is enabled and edited under Configure → Job Boards. Its settings are customisable, including the post-apply message. — [Edit internal job board](https://support.greenhouse.io/hc/en-us/articles/200521739-Edit-internal-job-board) (search snippet)
- **[Verified]** Tier split for boards: internal job board and multiple locations per job post are on all tiers. "Featured internal job posts" and "Multi-brand job boards" are Plus and Pro only. — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Reported]** Free ("organic") job board integrations include LinkedIn Limited Listings (needs a Company ID; less prominent than paid LinkedIn ads), Blind, Monster organic, Arbeitnow, Levels.fyi and ZipRecruiter. Paid Monster placements need separate enablement. Pay transparency lets pay ranges be added to posts so third-party boards do not show estimated salaries. — [Monster organic job posts](https://support.greenhouse.io/hc/en-us/articles/360046461692-Monster-organic-job-posts); [Arbeitnow](https://support.greenhouse.io/hc/en-us/articles/4402913089819-Arbeitnow-organic-job-posts); [Levels.fyi](https://support.greenhouse.io/hc/en-us/articles/15941787063451-Levels-fyi-organic-job-posts); [ZipRecruiter](https://support.greenhouse.io/hc/en-us/articles/360040321412-ZipRecruiter-integration) (search snippets)
- **[Verified]** The February 2026 release notes added job-board integrations "SEEK Ad Sync" (automated posting via feed, central ad rules, branding and spend visibility) and "Apply with SEEK" (pre-fills applications from a SEEK profile). — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Verified]** The integrations directory has a "Job distribution" category, and JobTarget is a listed partner for paid distribution. — [Integrations directory](https://integrations.greenhouse.com/); [JobTarget listing](https://integrations.greenhouse.com/partners/job-target)
- **[Verified]** The AI recruiting page promotes "Fast, branded job boards – Build your own beautifully branded job boards with ease, no coding or developer required", and the ATS page promotes "multilingual job boards". — [AI recruiting](https://www.greenhouse.com/ai-recruiting); [ATS](https://www.greenhouse.com/ats)
- **[Verified]** "Prospect posts & prospect review" (all tiers) lets a "job post" collect prospects rather than applications. — [Pricing, See all features](https://www.greenhouse.com/pricing)

### Inferences
- **[Assumption]** Separating Job from Job Post (1:N) and Job from Openings (1:N, each with its own dates) is a design choice Marthire should copy. It supports multi-board posting, multi-location adverts, headcount tracking and accurate time-to-fill per opening.
- **[Assumption]** Two-stage approval (recruit while budget sign-off is pending, but block offers) is well suited to NGOs and international organisations whose donor- or budget-approval cycles lag role opening.

### Gaps
- Application question configuration (standard versus custom questions, knockout questions) was not fetched in detail.
- The exact list of the three approval workflow types was not confirmed from the article body.

---

## 4. Applications and ATS: application questions, candidate profile, prospects vs candidates, stages, rejection, bulk actions, duplicates, parsing, tags, sources, referrals, agency portal

### Takeaway
A person exists either as a **prospect** (in the CRM: not yet applied, organised in prospect pools and stages) or as a **candidate** with one or more **applications**, one per job. Each application moves through that job's interview-plan stages, which start with Application Review and end with Offer. Rejection requires a reason (default plus custom). Bulk actions cover move, reject, email and merge. Duplicates are flagged automatically on email, phone or LinkedIn matches and merged irreversibly. Agencies and employee referrers have their own submission paths, tracked as sources.

### Cited Findings
- **[Reported]** Prospects and candidates are distinct. Once a prospect is encouraged to apply, the profile can be converted to a candidate and moved through the interview pipeline. — [CRM overview](https://support.greenhouse.io/hc/en-us/articles/360022793612-CRM-overview) (search snippet)
- **[Reported]** Default stages: plans start with "Application Review" and end with "Offer". Two stage types carry extra configuration. "Hiring Manager Review" adds a separate review stage assigned to the hiring manager. "Take home test" sends an assignment with a unique upload link. Stages can be created, picked from a library or copied from another job, and reordered by drag. Consistent stage names aid cross-job reporting. — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview)
- **[Reported]** Greenhouse suggests roughly 8–10 stages as a best practice. Default library stages include Application Review and Background Check. — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview) (search snippet); [Copy Greenhouse default stages](https://support.greenhouse.io/hc/en-us/articles/360000233411-Permission-policy-Allow-job-admins-to-copy-Greenhouse-default-stages) (search snippet)
- **[Reported]** Milestones are internal reporting markers set on a separate tab and invisible to candidates. "Candidate-facing stages" control what candidates see in MyGreenhouse. Stage alerts notify the team when a candidate sits in a stage too long. — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview)
- **[Reported]** Rejection reasons: default reasons (including "Duplicate") plus custom ones. Best practice is always to record a reason, which can be made mandatory through Configure → Permission Policies. Reasons can be hidden. — [Best practices: rejection reasons](https://support.greenhouse.io/hc/en-us/articles/360000769051-Best-practices-Strategic-use-of-rejection-reasons); [Hide rejection reason](https://support.greenhouse.io/hc/en-us/articles/360025225432-Hide-rejection-reason) (search snippets)
- **[Reported]** Bulk reject: filter, select, Edit Selected → Reject. Candidates cannot be un-rejected in bulk. To change the reason on bulk-rejected candidates you must un-reject and re-reject them, and there is no retroactive bulk reason assignment. — [Reject in bulk](https://support.greenhouse.io/hc/en-us/articles/360025552011-Reject-candidates-or-prospects-in-bulk); [Changing rejection reason for bulk rejected](https://support.greenhouse.io/hc/en-us/articles/115003086026-Changing-the-rejection-reason-for-bulk-rejected-candidates) (search snippets)
- **[Reported]** Duplicates: a "Duplicate" tag is applied when another profile matches on at least one of email, phone or LinkedIn URL. Bulk merge runs from the Candidates tab via Bulk Actions → Merge Candidates. Merges cannot be undone. On conflicts the primary candidate's data wins. Merging needs equal job-based permissions across all the candidate's jobs. The "Show Potential Duplicates" filter finds candidates to merge. — [Merge candidate profiles](https://support.greenhouse.io/hc/en-us/articles/115004506466-Merge-Candidate-Profiles) (search snippet)
- **[Verified]** Automation by tier: "Stage transitions", "Application review & filters", "Create & send forms" and "Bulk offers" are on all tiers. "Auto-reject & auto-advance" is Plus and Pro. "Application limits" is Pro only. — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Verified]** Resume parsing: "Greenhouse-patented parsing technology helps you review resumes quickly while keeping identifying details redacted". — [AI recruiting page](https://www.greenhouse.com/ai-recruiting)
- **[Reported]** Resume anonymization (Pro) is enabled per stage in the job's interview plan (Application Review and Hiring Manager Review). A proprietary ML model conceals address, email, phone and social links, and may not cover every part of review. — [Anonymize resumes](https://support.greenhouse.io/hc/en-us/articles/19864880540827-Anonymize-resumes) (search snippet); tier **[Verified]** in [pricing matrix](https://www.greenhouse.com/pricing)
- **[Reported]** Referrals: if enabled, most users can submit a referral from "Add a Referral" on their dashboard. Basic users can refer only to jobs with a live external post. Job Admins can also refer to their assigned jobs. — [Submit referrals from the dashboard](https://support.greenhouse.io/hc/en-us/articles/201982560-Submit-Referrals-from-the-Dashboard) (search snippet)
- **[Reported]** Agency portal: admins add an agency under Configure → Agencies, then invite agency recruiters by email. Recruiters create an Agencies account, submit candidates, see stage information and get feedback. Each agency recruiter is tracked as a referrer and the agency as a source. — [Agency recruiter guide](https://support.greenhouse.io/hc/en-us/articles/202924839-Agency-recruiter-guide); [Invite agency recruiter](https://support.greenhouse.io/hc/en-us/articles/200666389-Invite-Agency-Recruiter); [Redesign overview (Agencies moved to Configure)](https://support.greenhouse.io/hc/en-us/articles/6013087071643-Redesign-overview)
- **[Reported]** Tags: Greenhouse publishes "Best practices: candidate tags". — [Best practices: candidate tags](https://support.greenhouse.io/hc/en-us/articles/360004149852-Best-practices-candidate-tags) (search title only)
- **[Verified]** Spam and fraud controls at intake (Real Talent) are covered in section 12.

### Inferences
- **[Assumption]** Greenhouse's choices to make merges irreversible and to keep the primary record's data on conflict are pragmatic, but they show why merge previews and audit trails matter. Marthire could differentiate with a reversible merge history.
- **[Assumption]** Marthire's MVP should make rejection reasons mandatory at the data-model level, because Greenhouse treats them as essential for reporting and EEO hygiene.

### Gaps
- Candidate profile layout (tabs such as Activity Feed, Details, Offer Details, Scorecards) is only partially evidenced: "Offer Details tab" and "Activity Feed" appear in the DocuSign search results.
- Application-question builder details and source-tracking configuration were not fetched.

---

## 5. Sourcing and CRM: prospect pools, sourcing automation, events, CRM, Chrome extension

### Takeaway
Greenhouse CRM, included in all tiers, holds prospects in **prospect pools** with pool stages. Prospects come in through the Chrome extension, bulk import, prospect posts and events. Paid "Greenhouse Sourcing Automation" (Plus and up, or an add-on) adds contact lookups, multi-step email campaigns, AI-categorised replies and reporting. In October 2026 Greenhouse added a closed-beta "Sourcing in Greenhouse" that recommends active MyGreenhouse job seekers (6M+) for each job. This turns its candidate network into a sourcing channel.

### Cited Findings
- **[Reported]** "A prospect pool (and its subsequent stages) is a feature in Greenhouse CRM that enables your organization to organize prospects sourced online, at events, and/or from other job pipelines into a single manageable group." — [CRM overview](https://support.greenhouse.io/hc/en-us/articles/360022793612-CRM-overview) (search snippet)
- **[Reported]** The Chrome extension adds prospects from a website, a resume or manual entry into prospect pools or campaign pools. It runs duplicate checks on name, email, phone or LinkedIn URL. It requires Job Admin+ with "manage CRM and prospects" and is on Core/Plus/Pro. Contact lookup and campaign pools need a Sourcing Automation seat. — [Chrome extension for CRM](https://support.greenhouse.io/hc/en-us/articles/8304229988635); [Chrome extension for Sourcing Automation](https://support.greenhouse.io/hc/en-us/articles/8302875133083) (search snippets)
- **[Reported]** The Events app collects prospect information en masse at recruiting events (iOS app). If an event prospect later applies, the profiles merge and the prospect is counted as converted. — [CRM overview / Events](https://support.greenhouse.io/hc/en-us/sections/4405927255835-CRM) (search snippet)
- **[Verified]** Tier split from the pricing matrix:

  | Tier | Sourcing and CRM features |
  |---|---|
  | All tiers | Create prospects, prospect pools, prospecting Chrome plugin, "1 CRM event", bulk import, prospect posts and prospect review |
  | Plus and Pro | Talent discovery, contact lookups, email automation, texting |
  | Pro only | "Unlimited CRM events" |

  — [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** Sourcing Automation is described as "personalize and automate outreach… email campaigns and follow ups… reporting to see your effectiveness". Greenhouse CRM is described as "Organize prospects by pool or stage… reconnect with past candidates… keep outreach history". — [Sourcing page](https://www.greenhouse.com/sourcing)
- **[Reported]** AI in sourcing: "Prospect response review" sorts replies and auto-marks favourable responders as interested. "Sourcing Automation campaign creation" drafts campaigns. A "Resume personalization token" and an "Email generator" use OpenAI. These require Sourcing Automation. Last updated 25 November 2026. — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Verified]** "Sourcing in Greenhouse" works as follows: recommendations are "curated based on your job post and the hiring criteria your team creates, reviewed and actioned on by a recruiter". Job seekers opt in to being recommended and can flag one role as a "Dream Job". There is "No separate sourcing system, seats or manual imports". "6M+ job seekers in MyGreenhouse." Dream Job flaggers are "5× more likely to be hired" (vendor claim). — [Sourcing page](https://www.greenhouse.com/sourcing)
- **[Verified]** "Sourcing in Greenhouse is available to select customers in closed beta." A job seeker can mark one application a month as their Dream Job. — [Orchestrated Hiring Ecosystem press release, 15 Oct 2026](https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop)
- **[Reported]** A legacy "Greenhouse CRM license functionality grid" exists, showing CRM was previously licensed separately. — [CRM license grid (legacy)](https://support.greenhouse.io/hc/en-us/articles/360014882832-Greenhouse-CRM-License-Functionality-Grid) (search title)
- **[Verified]** The Feb 2026 release added LinkedIn RSC+, which connects LinkedIn projects to Greenhouse requisitions. — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)

### Inferences
- **[Assumption]** Greenhouse is turning its candidate-side network (MyGreenhouse) into a two-sided marketplace that feeds employers' sourcing. This is a strategic shift from pure SaaS ATS toward network effects. For Marthire, a candidate network in African markets could be a similar moat, since Greenhouse's network is likely US- and Europe-heavy.

### Gaps
- Sourcing in Greenhouse pricing and the regions or countries it covers were not found.
- The exact per-seat pricing of Sourcing Automation is not public.

---

## 6. Candidate search and filtering across the database

### Takeaway
Database-wide search lives on the "All Candidates" page. It has left-panel filters (job, stage, source, tags and so on) and a Full Text Search toggle that searches resume and profile text and supports Boolean operators. There is no native saved search; the workaround is bookmarking the filter URL. AI-assisted filtering ("Talent Filtering", keyword suggestions, Talent Matching, including a "Past candidates" tab with saveable filters) is layered on top.

### Cited Findings
- **[Reported]** Full-text resume search is switched on with the Full Text Search toggle in the All Candidates left panel. Results show a snippet of where terms appear. — [Search resumes for keywords](https://support.greenhouse.io/hc/en-us/articles/115004600186-Search-resumes-for-keywords) (search snippet)
- **[Reported]** Boolean search supports OR, NOT, quoted phrases and parentheses (for example, `architect NOT "software architect"`). — [Search candidates using Boolean queries](https://support.greenhouse.io/hc/en-us/articles/202360199-Search-candidates-using-Boolean-queries) (search snippet; article roughly 287 days old)
- **[Reported]** "There is no in-app functionality that enables a user to save a candidate search"; the suggested workaround is bookmarking the All Candidates URL, which encodes the filters. — [Save candidate search](https://support.greenhouse.io/hc/en-us/articles/200775575-Save-candidate-search) (search snippet)
- **[Reported]** Talent Filtering searches resume and note text with Preferred (OR) or Required (AND) keywords. Results can then be narrowed by location, referrals, scorecard status, education or custom criteria. — [Talent Filtering](https://support.greenhouse.io/hc/en-us/articles/27104809835291-Talent-Filtering) (search snippet)
- **[Reported]** Talent Matching's "Past candidates" tab supports "Save filters", which allows rediscovery of prior applicants. — [Past candidates in Talent Matching](https://support.greenhouse.io/hc/en-us/articles/51004677097627-Past-candidates-in-Talent-Matching) (search snippet)
- **[Reported]** "Keyword suggestions" (AI, all tiers) help narrow application review to the strongest matches based on criteria. — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Verified]** Talent Matching filters applicants "by priority candidates, fraud status, application date, location, and more". — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)

### Inferences
- **[Assumption]** The lack of saved searches is a long-standing UX gap that Marthire could close cheaply, for example with saved searches and alerts on new matching applicants.

### Gaps
- No semantic or vector search for recruiters outside Talent Matching was found.

---

## 7. Interviews: scheduling, calendar integration, interviewer training/calibration, debrief, kits, reminders

### Takeaway
Scheduling is native and included in every tier. It covers interviewer availability and working hours, interviewer limits and preferences, AI scheduling suggestions, scheduling links, candidate self-scheduling, automation rules, auto-replacement of interviewers who decline, and 15-minute buffer times (Feb 2026). It runs on Google Calendar and Outlook 365, with Calendly as an option. Kits reach interviewers through a link in the calendar invite. Notetaker records and maps notes to scorecard questions. No native interviewer-training module was found.

### Cited Findings
- **[Verified]** All tiers get interviewer limits and preferences, scheduling suggestions, interviewer availability and working hours, scheduling links, candidate self-scheduling, scheduling automation rules, scheduled take-home tests and AI Notetaker. — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Verified]** The ATS page lists scheduling key features: "Candidate self-scheduling, Scheduling links, Interviewer limits & preferences, AI scheduling suggestions, Auto-replace declined interviewers". — [ATS page](https://www.greenhouse.com/ats)
- **[Reported]** Automated scheduling searches for the best slots using candidate availability, interviewer availability and setup. Interviewers over their cap still appear but rank lower. Self-schedule requests show slots within the interviewer's working hours and need Google Calendar or Outlook 365 connected. For multi-interview stages, requests are sent per interview. Only Site Admins, or Job Admins with "email candidates/prospects", can send them. — [Schedule with automated scheduling](https://support.greenhouse.io/hc/en-us/articles/36255269371419-Schedule-an-interview-with-automated-scheduling); [Scheduling and calendars section](https://support.greenhouse.io/hc/en-us/sections/4405927206939-Scheduling-and-calendars) (search snippets)
- **[Verified]** Buffer times: schedulers can add buffers before and after interviews in 15-minute increments, and these are factored into availability. — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Reported]** The Calendly integration lets users schedule from Greenhouse with their own Calendly link. — [Calendly integration](https://support.greenhouse.io/hc/en-us/articles/360029649991-Calendly-integration) (search snippet)
- **[Reported]** The Interview Kit link opens the scorecard from the calendar invite. For it to work, the org's Greenhouse scheduling email must be added as a guest. — [Common Greenhouse definitions](https://support.greenhouse.io/hc/en-us/articles/115002277586-Common-Greenhouse-definitions)
- **[Verified]** Greenhouse Notetaker offers "Automatic interview recording and transcription; AI-generated notes and summaries; Notes organized around scorecard questions; One-click transfer to the scorecard". — [ATS page](https://www.greenhouse.com/ats)
- **[Reported]** Notetaker uses Recall.ai and OpenAI as providers and is on Core/Plus/Pro. — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Reported]** Reminders: an automatic scorecard reminder fires one hour after the interview, plus configurable reminders. Slack can deliver scorecard reminders. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide); [Slack integration](https://support.greenhouse.io/hc/en-us/articles/207344866-Slack) (search snippet)
- **[Verified]** "Candidate interview reminders" are on all tiers. — [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** Voice AI (launched to customers May 2026) is a two-way AI first-round voice interview. Recruiters and hiring managers set questions, rubric and context, and managers can calibrate scores. Outputs include score, recording, transcript, per-question explanations, flags for AI-generated answers and "cheat detection". It is available in 11 languages and integrates with 60+ ATSs. It does not score "Accent. Tone. Fluency. Pace. Stutters. Pauses. Personality. Confidence." — [Voice AI page](https://www.greenhouse.com/voice-ai-interviewing); [Ecosystem release](https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop)
- **[Reported]** The "Enabling teams guide" (Set your team up for structured hiring success) is guidance content rather than an in-product training module. — [Enabling teams guide](https://support.greenhouse.io/hc/en-us/articles/360039946971-Enabling-teams-guide) (search title)

### Inferences
- **[Assumption]** Debriefs happen as a team meeting (the "roundup"), supported in-product by scorecard summaries (AI) and the Candidate Insights Agent, rather than by a dedicated debrief workspace.
- **[Assumption]** Voice AI's language list is unknown. African languages are unlikely to be among the 11.

### Gaps
- No evidence of interviewer certification, shadowing or calibration tracking in the product. Voice AI "calibration" refers to AI scoring, not to human interviewers.
- Microsoft Teams as a calendar or meeting provider for self-scheduling was not confirmed. Only Google Calendar and Outlook 365 are documented.

---

## 8. Evaluation and decisions: scorecards, ratings, hiring team review, offers, offer approvals, e-signature, hire, and handoff to onboarding/HRIS

### Takeaway
Scorecards feed hiring-team review, which AI scorecard summaries now accelerate. Offers are generated from templates with tokens and custom offer fields, routed through offer approvals (or blocked by stage-2 job approval), and sent with native e-signature or DocuSign or Dropbox Sign. Marking the candidate hired closes the opening. Data then flows to Greenhouse Onboarding or an HRIS.

### Cited Findings
- **[Reported]** Scorecard summaries (AI, all tiers) condense interviewer scorecards into "points of agreement, disagreement, and notable quotes". Scorecard text refinement fixes grammar and clarity. — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Verified]** All tiers get "e-Signature", "Bulk offers" and "Offer forecast". "Dependent offer fields" are Plus and Pro. — [Pricing, See all features](https://www.greenhouse.com/pricing)
- **[Verified]** Custom offer field dependencies let template availability depend on offer custom-field values (for example, Relocation or Bonus Type). — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Reported]** Offer forecast "predicts when an offer might be accepted and when a new hire might start, per job" using historical job data (Greenhouse's own model). — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Reported]** Offer documents created outside Greenhouse: complete any offer approvals, then "Send with Greenhouse". The signed copy can be uploaded later in Offer Details. — [Send an offer document created outside Greenhouse](https://support.greenhouse.io/hc/en-us/articles/200485379) (search snippet)
- **[Reported]** The DocuSign integration adds signature tokens to offer templates. Three DocuSign statuses show in the candidate's Offer Details tab, and the signature date appears in the Activity Feed. Editing offer templates requires "Can manage offer templates". — [DocuSign integration](https://support.greenhouse.io/hc/en-us/articles/205633569) (search snippet)
- **[Reported]** A Dropbox Sign integration also exists. — [Dropbox Sign integration](https://support.greenhouse.io/hc/en-us/articles/11091830746395-Dropbox-Sign-integration)
- **[Reported]** Two-stage job approval blocks offer generation until stage-2 approval. — [Job approvals](https://support.greenhouse.io/hc/en-us/articles/360025756071)
- **[Reported]** After the offer is accepted the candidate is marked hired, which closes the job (opening) and keeps time-to-hire data accurate. — [Structured hiring guide](https://support.greenhouse.io/hc/en-us/articles/360039539772-Structured-hiring-guide)
- **[Verified]** Onboarding handoff: "Candidate data flows automatically between your HRIS and Greenhouse; Automated tasks go to the right people… Branded welcome portal… Built-in e-signature forms and verification support". — [ATS page, Onboarding tab](https://www.greenhouse.com/ats)
- **[Verified]** The integrations directory has an "HRIS & onboarding" category. Deel is a "Preferred Partner" ("Hire and pay employees nearly anywhere on the globe"). — [Integrations directory](https://integrations.greenhouse.com/)
- **[Verified]** Greenhouse Onboarding added scheduled reporting in Feb 2026. — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)

### Inferences
- **[Assumption]** Because Deel and other EOR partners are first-class integrations, Greenhouse customers hiring in Africa without local entities typically hand off from Greenhouse to an EOR. Marthire could make that handoff (and local payroll or HRIS) native for African markets.

### Gaps
- Offer approval chain configuration (approver groups by offer amount or level) was not fetched in detail.
- Whether Greenhouse Onboarding is sold separately from Recruiting, and its pricing, was not confirmed.

---

## 9. Communication: email templates, candidate emails, automation and reminders, notifications, Slack/Teams

### Takeaway
Email is template-and-token driven, with company-wide templates and personal "My Templates", tokens and custom tokens, signatures, and sending via Greenhouse or a custom SMTP or Mailgun domain (self-service since Feb 2026). Texting and sequenced email automation are Plus and up. Internal notifications run through email, the dashboard, a mobile push app and Slack. No first-party Teams notification app was found.

### Cited Findings
- **[Reported]** Tokens auto-populate values in email and offer templates. Custom tokens can be created per custom field. The `{{My_Signature}}` token inserts the user's signature. Template types and permissions ("manage company email and social media templates") are documented. — [Token glossary](https://support.greenhouse.io/hc/en-us/articles/360007039771-Token-glossary); [Create custom tokens](https://support.greenhouse.io/hc/en-us/articles/200871485-Create-custom-tokens-for-email-and-offer-templates); [Add and edit email templates](https://support.greenhouse.io/hc/en-us/articles/115004020946-Add-and-edit-email-templates) (search snippets)
- **[Verified]** Self-service custom SMTP: organisations can manage email sending under Configure → Email settings and switch between custom SMTP and Mailgun without contacting support. — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Verified]** All tiers get "SMTP relay", "Self-service custom SMTP" and "Bulk email update tool". "Email automation" and "Texting" are Plus and Pro. — [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** Texting is an Alliance Partner integration: "Texting, powered by Paylocity + Grayscale — Text, send bulk messages and automate communication all within Greenhouse." — [Integrations directory](https://integrations.greenhouse.com/)
- **[Reported]** AI "Email generator" creates or modifies email template content, including length and tone (all tiers; sourcing emails need Sourcing Automation). — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Reported]** Slack: users enable notifications in Account Settings (Basic and above), and an admin can remove the integration org-wide. Job and Site admins can send scorecard reminders and new-scorecard alerts through Slack. @mention alerts for scorecards and notes are supported. — [Slack integration](https://support.greenhouse.io/hc/en-us/articles/207344866-Slack) (search snippet); [Slack Marketplace listing](https://slack.com/marketplace/A0J6STP1A-greenhouse)
- **[Reported]** Stage alerts notify team members when candidates sit in a stage too long. — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview)
- **[Verified]** The Candidate Insights Agent "surfaces hiring manager briefings and candidate status updates to help prevent drop-off" (expected Q3 2026). — [Press release 10 Jun 2026](https://www.greenhouse.com/newsroom/greenhouse-launches-new-ai-capabilities-built-to-strengthen-structured-hiring-not-shortcut-it)

### Inferences
- **[Assumption]** For African markets, WhatsApp is the dominant candidate channel. Greenhouse offers only SMS texting through a partner, on Plus and up, so native WhatsApp messaging is a clear differentiation opportunity for Marthire.

### Gaps
- No native Microsoft Teams notification app was confirmed. Teams appears only in video-interviewing or collaboration integration listings.
- The rules engine for automated candidate emails on stage change (whether stage-transition automation can send emails) was not confirmed in detail.

---

## 10. Reporting and analytics: report builder, dashboards, pipeline/velocity/funnel, DEI (anonymised review, EEOC), and tiering

### Takeaway
Greenhouse runs two reporting generations side by side. One is the classic "Essential" reports and dashboards plus Report Builder (40+ prebuilt reports). The other is the new **Greenhouse Analytics** (open beta, all tiers), built on data views, visualisations and dashboards. AI arrived in 2026: an Analytics Chart Agent/Builder (plain-text questions to charts), AI Report Insights, and AI report filters (Plus and up). The BI Connector is Plus and up. DEI reporting (EEOC and demographic reports with small-group suppression) is on all tiers. Resume anonymisation is Pro only.

### Cited Findings
- **[Verified]** Reporting is promoted with "40+ pre-built reports and dashboards; Flexible custom reporting for analysts; Easy exporting and visualizations; AI Chart Builder and reporting insights; MCP and business intelligence connectors". — [ATS page](https://www.greenhouse.com/ats)
- **[Verified]** Tiers:

  | Tier | Reporting features |
  |---|---|
  | All tiers | "Greenhouse Goals", "Essential reports & dashboards", "Custom reports & dashboards", "DE&I data & reports" |
  | Plus and Pro | "AI report filters", "BI Connector" |

  — [Pricing](https://www.greenhouse.com/pricing)
- **[Reported]** Greenhouse Analytics is in open beta on all current tiers (Core/Plus/Pro). It has three layers. A data view is a saved configuration of data, fields and filters, and is explicitly not called a report. A visualization is a chart or table inside a dashboard. A dashboard combines visualizations, possibly from different data views. Example subjects: Applications, Jobs, Offer versions, Openings. Last updated 22 June 2026. — [Greenhouse Analytics](https://support.greenhouse.io/hc/en-us/articles/48054821912603)
- **[Verified]** Analytics Chart Agent "turns plain-text questions into charts" (June 2026). AI Report Insights "turns dashboard data into clear, shareable summaries with suggested next steps" (expected August 2026). — [Press release 10 Jun 2026](https://www.greenhouse.com/newsroom/greenhouse-launches-new-ai-capabilities-built-to-strengthen-structured-hiring-not-shortcut-it)
- **[Reported]** AI Insights summarises an Analytics dashboard and ranks notable findings using sampled dashboard data (all tiers). Report filters suggest filters from a natural-language prompt (Plus and Pro). — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Reported]** Classic report dashboards are reached from the Essentials library. Widgets include a pipeline-history funnel chart and an applications-over-time trend. Report Builder starts from a template or from scratch. Custom report building was tied to the legacy Advanced/Expert tiers. — [Report dashboards overview](https://support.greenhouse.io/hc/en-us/articles/4408761575963-Report-dashboards-overview); [Report Builder overview](https://support.greenhouse.io/hc/en-us/articles/360000954692-Report-Builder-overview) (search snippets)
- **[Reported]** The EEOC report compiles responses anonymously. Individual responses cannot be associated with applications. Only Site Admins with "Can see EEOC and demographic reports" can run it. The standard demographic data report shows "<5" where fewer than five candidates were hired in a category. — [EEOC report](https://support.greenhouse.io/hc/en-us/articles/204636035-Equal-Employment-Opportunity-Commission-EEOC-report); [Standard demographic data report](https://support.greenhouse.io/hc/en-us/articles/7987759577243-Standard-demographic-data-report) (search snippets)
- **[Verified]** All tiers get "U.S. standard & custom demographic questions", "Company initiative for DE&I", "Demographic data consent", "EEOC data management" and "Single-purpose consent". "Resume anonymization" is Pro only. — [Pricing](https://www.greenhouse.com/pricing)
- **[Reported]** A 2018 release let organisations hide applicant names in Application Review. This is old and may have been superseded by resume anonymization. — [Release Notes 2018 Oct 12](https://support.greenhouse.io/hc/en-us/articles/360017409532-Release-Notes-2018-Oct-12) (search snippet)
- **[Third-party]** Pipeline funnel and velocity metrics depend on stage and status history, so BI syncs need recurring history pulls. — [Metabase Greenhouse guide](https://www.metabase.com/integrations/greenhouse)

### Inferences
- **[Assumption]** Greenhouse's DEI tooling is US-centric (EEOC, U.S. standard demographic questions). Custom demographic questions offer a path for other jurisdictions, but no Africa-specific reporting templates exist (for example, South Africa's Employment Equity / EE reports). That is a gap Marthire could own for South African and other regulated markets.

### Gaps
- A full list of the "40+" prebuilt reports was not retrieved. Names such as pipeline, velocity and source-of-hire were not confirmed one by one.
- Whether classic Report Builder will be retired in favour of Analytics was not stated.

---

## 11. AI and automation features currently offered, Greenhouse's responsible-AI principles, and limits

### Takeaway
Greenhouse lists 19 named AI features in its help centre (Nov 2026), most powered by OpenAI. Several are on all tiers. In 2026 it added agentic or assistant features (Job Kickoff, Candidate Insights, Chart Agent, MCP, Notetaker, Voice AI). Its positioning is "AI inside structured hiring". It publishes five principles, never uses composite candidate scores, never auto-advances or auto-rejects through AI, does not train on customer personal data, holds ISO 42001 certification, runs monthly Warden AI bias audits, and offers org-level toggles under Configure → AI Tools.

### Cited Findings
- **[Reported]** The 19 AI features are listed below with their tier and provider. Last updated 25 November 2026. — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)

  | Feature | Tier / requirement | Provider |
  |---|---|---|
  | Scorecard summaries | All | OpenAI |
  | Keyword suggestions | All | OpenAI |
  | Talent Matching | Core/Plus/Pro with Real Talent add-on | OpenAI |
  | Talent Matching assistant (drafts the calibration) | Real Talent add-on | OpenAI |
  | Greenhouse Notetaker | Core/Plus/Pro | Recall.ai + OpenAI |
  | Candidate Insights | Core/Plus/Pro; "only uses data the user already has permission to view" | OpenAI |
  | Report filters | Plus/Pro | OpenAI |
  | AI Insights (dashboard summaries) | All | OpenAI |
  | Resume anonymization | Pro | Greenhouse AI |
  | Interview question suggestions | All | OpenAI |
  | Prospect response review | Sourcing Automation | OpenAI |
  | Scorecard attribute suggestions | All | OpenAI |
  | Job notes summarization (excludes private notes) | All | OpenAI |
  | Sourcing Automation campaign creation | Sourcing Automation | OpenAI |
  | Resume personalization token | All; emails need Sourcing Automation | OpenAI |
  | Scorecard text refinement | All | OpenAI |
  | Email generator | All | OpenAI |
  | Offer forecast | All | Greenhouse AI |
  | Job post description suggestions | All | OpenAI |

- **[Verified]** The June 2026 wave covered six features, with these dates:

  | Feature | Status in the June 2026 release |
  |---|---|
  | Greenhouse MCP | Rolling out |
  | Analytics Chart Agent | June 2026 |
  | Greenhouse Notetaker | Mid-July 2026 |
  | AI Report Insights | August 2026 |
  | Job Kickoff Agent | Q3 2026 |
  | Candidate Insights Agent | Q3 2026 |

  — [Press release 10 Jun 2026](https://www.greenhouse.com/newsroom/greenhouse-launches-new-ai-capabilities-built-to-strengthen-structured-hiring-not-shortcut-it)
- **[Verified]** The ATS page lists "Job Kickoff Assistant", "Candidate Insights Assistant" and "Analytics Chart Builder", and says "Coming soon: the Greenhouse Agent to help across every stage of hiring" (a Greenhouse Recruiting Agent answering pipeline questions from anywhere in the app). — [ATS page](https://www.greenhouse.com/ats)
- **[Verified]** Greenhouse MCP (product page dated July 2026) gives "permissioned access to Greenhouse data" for org-approved tools (Claude, ChatGPT, Gemini, Copilot). It is "currently in Open Beta and available to all users on Greenhouse's new tiers (Core, Plus, and Pro)". Use cases include health briefs, executive summaries, bottleneck identification, data-quality audits, and comparing interview kits and scorecards across jobs. — [Greenhouse MCP](https://www.greenhouse.com/product-features/greenhouse-mcp); [ATS page](https://www.greenhouse.com/ats)
- **[Verified]** The five AI principles: (1) Structured hiring is at the core; (2) Hiring, reimagined; (3) Grounded in the human experience; (4) Decision ownership is explicit; (5) Explainability is non-negotiable. — [AI principles](https://www.greenhouse.com/ai-principles)
- **[Verified]** Governance commitments:
  - A cross-functional AI Ethics Committee with "authority to block features".
  - "Greenhouse does not use personal data from customers to train internal LLMs, proprietary models or third-party models."
  - "No composite people-scoring… discrete categories (e.g., Strong, Good, Partial, Limited) with explanations."
  - Monthly Warden AI bias audits of Talent Matching and AI Interviewer across ten protected classes, with results published.
  - Org-level on/off toggles under Configure → AI Tools. Enterprise customers can set features opt-in by default. Candidates can request manual review for Talent Matching, which can be enabled per office, department or job.

  — [AI principles](https://www.greenhouse.com/ai-principles)
- **[Verified]** Certifications and regulatory alignment: ISO 42001:2023 certification. Alignment with NYC Local Law 144, Colorado SB 205, the EU AI Act and California FEHA. TLS 1.2+ in transit and AES-256 at rest. "Greenhouse AI is available across all plans (Core, Plus, Pro)… Advanced features like AI-powered report filters and resume anonymization are available on higher tiers." — [AI recruiting page](https://www.greenhouse.com/ai-recruiting)
- **[Verified]** The compare page claims "20+ AI features already in the platform". — [Compare page](https://www.greenhouse.com/compare)
- **[Verified]** Talent Matching "never advances or rejects candidates automatically". — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)

### Inferences
- **[Assumption]** Greenhouse's reliance on OpenAI as the sub-processor for most features means customer data flows to a US LLM provider. African data-protection regimes (for example, Nigeria's NDPA and Kenya's DPA) may need cross-border transfer assessments. Marthire can compete with transparent model and provider choices and local-hosting options.
- **[Assumption]** Rule-based "Auto-reject & auto-advance" (Plus and up) is separate from AI. Greenhouse keeps AI strictly assistive, which is a positioning line Marthire might mirror.

### Gaps
- Voice AI pricing: the FAQ question "How is Voice AI priced?" exists, but the answer was collapsed and not captured.
- The full list of Voice AI's 11 languages was not captured.

---

## 12. Fraud and identity verification (Greenhouse Real Talent)

### Takeaway
Real Talent (launched June 2025; generally available inside Recruiting per the Feb 2026 release notes) gives three layers of "trust". The first is fraud and spam detection: signal-based flags plus a customer-managed blocklist. The second is AI Talent Matching, which ranks against recruiter-defined weighted calibrations. The third is identity verification through CLEAR (biometric plus government ID), which can be triggered at chosen moments such as before interviews or offers. Voice AI adds cheat-detection and resume-authenticity layers.

### Cited Findings
- **[Verified]** Real Talent is "a suite of products designed to help organizations reduce fraud, improve signal quality, and build trust across the hiring pipeline". Its parts:
  - Fraud detection screens "using objective digital signals".
  - Spam blocklist is "a customer-configured control that blocks known malicious IP addresses, email addresses, or domains before applications reach recruiters".
  - Talent Matching uses "recruiter-defined and weighted calibrations".
  - Identity verification happens "through CLEAR®… using biometric and government ID verification".
  
  The page is dated February 2026. — [Real Talent page](https://www.greenhouse.com/product-features/greenhouse-real-talent)
- **[Verified]** Fraud detection analyses "signals like phone number, email, IP address, and location". Identity checks "can be triggered at key moments in the process, like before interviews or offers". Talent Matching filters by "skills, industry, and experience", and recruiters "see exactly why a candidate was flagged". "Contact your account team… to get access to Real Talent." — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Verified]** Tiering in the pricing matrix: "Talent Matching" and "Spam and IP blocklists" are on all tiers. "Fraud detection" and "CLEAR ID verification" are Plus and Pro. Plan cards say Core has "Real Talent: Talent Matching", Plus has "Real Talent: fraud & spam detection", and Pro has "Real Talent: enterprise-level features". — [Pricing](https://www.greenhouse.com/pricing)
- **[Reported, conflicting]** The help-centre AI features article says Talent Matching requires the "Real Talent add-on" on Core/Plus/Pro. That conflicts with the pricing page listing it as included in Core. — [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features) vs [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** The Persona integration (identity verification at critical hiring moments) was added to the integrations directory in Feb 2026, giving an alternative to CLEAR. — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Verified]** Voice AI offers "Flags for inconsistencies and AI-generated answers; Cheat detection flags signs that a candidate is getting outside help, timestamped in the transcript; Fraud detection plus a resume authenticity layer". — [Voice AI page](https://www.greenhouse.com/voice-ai-interviewing)
- **[Reported]** Real Talent launched 3 June 2025 and was named a 2026 Top HR Product by HR Executive. A separate launch for Australian customers came with SEEK integrations. — [Real Talent launch release](https://www.greenhouse.com/de/newsroom/greenhouse-real-talent-tm-launches-to-fix-overwhelming-candidate-pipelines-while-combatting-fraud-and-spam-in-hiring); [Australia release](https://www.greenhouse.com/newsroom/greenhouse-reinforces-commitment-to-australian-customers-with-real-talent-launch-and-new-seek-integrations) (search titles); [Ecosystem release](https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop)

### Inferences
- **[Assumption]** CLEAR's verification depends on supported government IDs. Coverage of African national IDs, such as Nigeria's NIN, Kenya's Huduma Namba or Ghana Card, is unconfirmed and probably limited. A Marthire integration with African ID-verification providers (for example, Smile ID or Youverify) would be a meaningful regional differentiator.

### Gaps
- No documentation was found on which countries or ID types CLEAR verification supports inside Greenhouse.
- Real Talent add-on pricing is not public.

---

## 13. Integrations and APIs: Harvest, Job Board API, Ingestion, webhooks, marketplace size

### Takeaway
Greenhouse's moat includes a large partner ecosystem: the directory lists 462 integrations, and the marketing headline says "over 400". APIs cover the main use cases: Harvest for full data read/write (now v3 with OAuth 2.0), the Job Board API for custom careers sites, the Ingestion API for sourcing partners, the Assessment API, the Onboarding API, recruiting and onboarding webhooks, an audit-log API, and since 2026 an MCP server.

### Cited Findings
- **[Verified]** The directory headline reads "With over 400 pre-built integrations and open API". The directory itself lists "1 - 16 of 462". Categories are HRIS & onboarding, Job distribution, Sourcing, Screening tools, Productivity & collaboration, Candidate experience and Analytics. Filters cover Regions, Languages, Company sizes and Features. Preferred partners include ChartHop, Checkr, Criteria Corp and Deel. — [Integrations directory](https://integrations.greenhouse.com/); screenshot `greenhouse-integrations-marketplace.png`
- **[Reported]** Harvest API v1 and v2 are "deprecated and unavailable after August 31, 2026". Harvest v3 uses OAuth 2.0 client credentials instead of API keys. — [Harvest docs](https://developers.greenhouse.io/harvest.html) (search snippet); [Zapier notice](https://help.zapier.com/hc/en-us/articles/47585848967437-Action-required-Update-your-Greenhouse-Zaps-before-the-Harvest-API-deprecation)
- **[Third-party, conflicting]** Workato cites 30 August 2026 as its removal date for v1/v2 support. — [Workato migration](https://docs.workato.com/en/connectors/greenhouse/migration.html)
- **[Verified]** Harvest v3 can filter applications by stage name (Feb 2026). — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Reported]** The Ingestion API lets sourcing partners submit prospects and candidates, authenticating with OAuth 2.0 or basic auth. The Assessment API uses basic auth over HTTPS for assessment vendors. The Onboarding API gives programmatic access to employee data (described by an aggregator as GraphQL). The Job Board API is for building custom careers pages. Recruiting and Onboarding webhooks exist; an aggregator says they are HMAC SHA-256 signed. — [Developer resources](https://developers.greenhouse.io/); [API connectivity](https://support.greenhouse.io/hc/en-us/articles/360029266032-How-to-Establish-API-connectivity) (search snippets); [Third-party: getknit](https://getknit.dev/blog/greenhouse-api)
- **[Verified]** The security page mentions an "audit log API" and SCIM user provisioning. The pricing matrix lists "Developer sandbox", "Sandbox sync" and "Audit log" as Pro only, and "API-only job custom fields" as Plus and Pro. — [Security](https://www.greenhouse.com/security); [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** The Feb 2026 integration additions were MyCulture.ai, Prevue, SEEK Ad Sync, Apply with SEEK, LinkedIn RSC+, TalentinoAI, SwiftLynx AI, Benchmarket and Persona. — [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Verified]** Voice AI "works even for employers that don't use Greenhouse's ATS" (60+ ATS integrations). — [Ecosystem release](https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop); [Voice AI](https://www.greenhouse.com/voice-ai-interviewing)

### Inferences
- **[Assumption]** The forced Harvest v3 migration (OAuth 2.0, new field names) in 2026 likely caused integration churn for customers. This is a window where competitors can pitch migration support.

### Gaps
- The developer portal is JavaScript-rendered and could not be fetched, so rate limits and the full API list were not read from primary pages.

---

## 14. Plans and pricing

### Takeaway
There are three current plans, **Core** ("Bring structure to hiring"), **Plus** ("Optimize your operation") and **Pro** ("Manage hiring complexity"). Each builds on the one below. Pricing is quote-only and depends on plan, hiring volume, organisational complexity and required features; no list prices are published. The legacy tiers, still referenced in docs, were Essential, Advanced and Expert. Paid add-ons sit outside the tiers: Real Talent (partly), Sourcing Automation seats, Voice AI and Onboarding.

### Cited Findings
- **[Verified]** "Greenhouse pricing is customized based on your company's hiring needs. You choose a plan – Core, Plus or Pro… A Greenhouse expert can recommend the right plan and provide custom pricing." Cost depends on "the plan you choose…, your hiring volume and organizational complexity, and the features and capabilities required". Upgrades are possible at any time. — [Pricing page](https://www.greenhouse.com/pricing); screenshot `greenhouse-pricing.png`
- **[Verified]** Plan cards:

  | Plan | Best for | Includes |
  |---|---|---|
  | **Core** | Establishing a consistent hiring process; replacing manual tools with automation; fair, repeatable practices | Sourcing & CRM; structured interview kits & scorecards; AI Notetaker; scheduling; reporting & analytics; SSO; Real Talent: Talent Matching |
  | **Plus** | Adding teams, locations or brands; automation; expanded reporting and process control | Everything in Core, plus AI-powered report filters; Business Intelligence Connector; Greenhouse Sourcing Automation; texting; Real Talent: fraud & spam detection |
  | **Pro** | Operating across regions and business units; advanced governance, auditability and data security; developer tools | Everything in Plus, and unlimited CRM events; enterprise-level data configuration and security; audit log; developer sandbox & sync; Real Talent: enterprise-level features |

  — [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** The full "See all features" matrix was extracted from the page DOM on 2026-12-14. Y means included; N means not included.

  | Group | Core | Plus | Pro |
  |---|---|---|---|
  | **Sourcing & CRM**: create prospects, prospect pools, Chrome plugin, 1 CRM event, bulk import, prospect posts & review | Y | Y | Y |
  | Talent discovery, contact lookups, email automation, texting, featured internal job posts, multi-brand job boards | N | Y | Y |
  | **Candidate experience**: MyGreenhouse; name pronunciation, pronouns, preferred name; company DE&I initiative; U.S. standard & custom demographic questions; candidate interview reminders; configurable candidate survey; internal job board; multiple locations per post | Y | Y | Y |
  | Resume anonymization | N | N | Y |
  | **Scheduling**: interviewer limits & preferences, suggestions, availability & working hours, links, self-scheduling, automation rules, job & offer approvals | Y | Y | Y |
  | **Interviewing & decisions**: AI Notetaker, scheduled take-home tests, e-Signature, scorecard attribute suggestions, interview question suggestions, offer forecast, job post description suggestions, application review & filters, create & send forms, bulk offers, stage transitions | Y | Y | Y |
  | Dependent offer fields, auto-reject & auto-advance | N | Y | Y |
  | **Reporting**: Greenhouse Goals, essential reports & dashboards, custom reports & dashboards, DE&I data & reports | Y | Y | Y |
  | AI report filters, BI Connector | N | Y | Y |
  | **Data, security & dev**: SMTP relay, self-service custom SMTP, single-purpose consent, demographic data consent, EEOC data management, bulk email update tool, granular user permissions, interviewer groups, SSO, custom fields, bulk edit jobs & fields | Y | Y | Y |
  | Dependent custom fields, automated user management, API-only job custom fields | N | Y | Y |
  | Application limits, configurable restricted file settings, configurable session time-outs, developer sandbox, audit log, sandbox sync | N | N | Y |
  | **Real Talent**: Talent Matching, spam and IP blocklists | Y | Y | Y |
  | Fraud detection, CLEAR ID verification | N | Y | Y |

  — [Pricing page, "See all features" modal](https://www.greenhouse.com/pricing)
- **[Reported]** The legacy tiers Essential, Advanced and Expert are still referenced in help articles alongside the new tiers. — [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview); [Job approvals](https://support.greenhouse.io/hc/en-us/articles/360025756071)
- **[Reported]** Add-ons and seats: Sourcing Automation seats are needed for contact lookup and campaign pools. Real Talent is described as an add-on in the AI features doc. — [Chrome extension for Sourcing Automation](https://support.greenhouse.io/hc/en-us/articles/8302875133083); [Greenhouse AI features](https://support.greenhouse.io/hc/en-us/articles/33043749845403-Greenhouse-AI-features)
- **[Third-party]** Third-party guides (for example 100Hires, HeroHunt, Capterra) publish price estimates and disagree on billing (annual versus monthly). None is verified by Greenhouse. — [Capterra pricing](https://www.capterra.com/p/133100/Greenhouse/pricing/); [100Hires](https://100hires.com/greenhouse-pricing.html); [HeroHunt](https://www.herohunt.ai/blog/greenhouse-recruiting-full-pricing-guide-2026/)

### Inferences
- **[Assumption]** Gating is mostly on scale and governance: multi-brand boards, BI, automation, audit log and sandbox. Core structured-hiring features stay on all tiers. Notably, fraud detection and CLEAR ID verification are Plus and up, while basic spam blocklists are in Core.
- **[Assumption]** Quote-only, volume- and complexity-based pricing, typically annual, is opaque and expensive for SMEs. Transparent per-seat or per-job pricing in local currency is a credible Marthire wedge in African markets.

### Gaps
- No official price points, minimum contract size or currency information. Specific third-party dollar ranges were deliberately not recorded because they could not be traced to a primary source.

---

## 15. Navigation: top-level sections, personal dashboard for interviewers and hiring managers, mobile app

### Takeaway
The web app has a slim top bar with the most-used pages: Jobs, Candidates, CRM, Reports and Integrations, plus a Configure gear and an account menu showing initials. A product switcher by the logo toggles Recruiting and Onboarding. "My Dashboard" is a personal task hub showing approvals, interviews and scorecards due, referrals and followed jobs. Each job has a left-side Job Dashboard menu (including per-job Sourcing). iOS and Android apps cover application review, kits, scorecards and approvals.

### Cited Findings
- **[Reported]** Redesign, last updated 30 November 2026:
  - The ellipsis menu was removed, and CRM, Reports and Integrations moved to the primary bar.
  - The logo returns to the dashboard, and a dropdown next to it switches between Greenhouse Recruiting and Greenhouse Onboarding.
  - The account menu now shows initials. Internal jobs moved to "Helpful Links" and approvals to "My Approvals", both on the right of My Dashboard.
  - The Job Dashboard nav moved to the left side, and Sourcing is reached per job via Job Dashboard → Sourcing.
  - Inclusion moved to Configure → Inclusion Tools, and Agencies to Configure → Agencies. "Job Boards" was renamed "Job Boards & Posts".
  
  — [Redesign overview](https://support.greenhouse.io/hc/en-us/articles/6013087071643-Redesign-overview)
- **[Reported]** The dashboard "surfaces tasks across all jobs in a centralized location" and can be personalised, for example to view candidates you referred or jobs you follow. — [Personalize my Dashboard](https://support.greenhouse.io/hc/en-us/articles/115003243886-How-do-I-personalize-my-Dashboard-) (search snippet)
- **[Reported]** Configure sub-areas referenced across docs:

  | Configure sub-area | Source |
  |---|---|
  | Custom Options; Job Setup Flow | [Configure Job Setup Flow](https://support.greenhouse.io/hc/en-us/articles/204923599-Configure-Job-Setup-Flow) |
  | Permission Policies | [Rejection reasons best practices](https://support.greenhouse.io/hc/en-us/articles/360000769051-Best-practices-Strategic-use-of-rejection-reasons) |
  | Job Boards & Posts; Agencies; Inclusion Tools | [Redesign overview](https://support.greenhouse.io/hc/en-us/articles/6013087071643-Redesign-overview) |
  | Candidate Portal (MyGreenhouse) | [Redesign overview](https://support.greenhouse.io/hc/en-us/articles/6013087071643-Redesign-overview) (search snippet) |
  | Email settings | [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026) |
  | AI Tools | [AI principles](https://www.greenhouse.com/ai-principles) |

- **[Reported]** The mobile app (iOS 11+, Android 6+, and Apple-silicon Macs) lets users review applications (recruiters: reject, advance, skip, leave feedback; hiring managers have their own review area), view upcoming interview kits, view candidate profiles, submit scorecards, approve offers and jobs from the Home Screen, and view open jobs' pipelines. Application Review requires the Recruiter hiring-team role and Hiring Manager Review the Hiring Manager role. SSO is supported. Last updated 26 February 2025. — [Greenhouse Recruiting mobile app](https://support.greenhouse.io/hc/en-us/articles/360000397992-Greenhouse-Recruiting-mobile-app); [App Store listing](https://apps.apple.com/us/app/id1112028249)
- **[Verified]** The marketing site's IA (footer "Capabilities") lists Talent sourcing, Fraud detection, Interviewing, Notetaker, Scheduling, Reporting & analytics, AI Recruiting, MCP, Onboarding and Integrations. The "Company size" segments are Modern enterprise, Scaling company and Early-stage business. — [Pricing page footer](https://www.greenhouse.com/pricing)

### Inferences
- **[Assumption]** The exact left-to-right order of primary nav items (believed to be Dashboard via logo, Jobs, Candidates, CRM, Reports, Integrations, then search and the Configure gear) is from general product knowledge and was not verified on a current screenshot.

### Gaps
- No public, current screenshot of the logged-in app was available. Marketing imagery is stylised, so the UI layout was not verified visually.

---

## 16. Positioning and differentiation: target size, regions, claims, customer counts

### Takeaway
Greenhouse repositioned in October 2026 from "all-together hiring platform" ATS to an "Orchestrated Hiring Ecosystem". That ecosystem combines sourcing (a MyGreenhouse network of 6M+ job seekers), interviewing (Voice AI), the ATS and Real Talent around structured hiring, with "people accountable for every decision". It targets mid-market to enterprise and still serves early-stage companies. It claims 7,500+ customers and G2 Fall 2026 leadership for Enterprise, Mid-Market and EMEA.

### Cited Findings
- **[Verified]** The homepage headline is "Hiring. Orchestrated." ("Sourcing, interviewing and ATS solutions in one place"). It claims "Trusted by 7,500+ companies and millions of job seekers worldwide". — [Homepage](https://www.greenhouse.com/); screenshot `greenhouse-home.png`
- **[Verified]** On 15 October 2026 Greenhouse launched the "Orchestrated Hiring Ecosystem" with this argument: "Job seekers use AI to fire off hundreds of applications, employers use AI to filter them". It cites its own research (86% of U.S. recruiters say at least half of applications are AI-written; fewer than 7% of applicants get an interview). The CEO and co-founder is Daniel Chait. — [Ecosystem press release](https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop)
- **[Verified]** "Thousands of companies, including Anthropic, HubSpot, and the NFL, run their hiring on Greenhouse." Awards cited: G2 2026 lists, TIME Best Inventions 2025 (Dream Job), HR Executive 2026 Top HR Products (Real Talent) and Forbes Cloud 100. — [Press release 10 Jun 2026](https://www.greenhouse.com/newsroom/greenhouse-launches-new-ai-capabilities-built-to-strengthen-structured-hiring-not-shortcut-it)
- **[Verified]** The compare page claims "Top ATS for Enterprise", "Top ATS for Mid-Market" and "Top ATS in EMEA" (G2 Grid reports, Fall 2026). It also claims "G2 98% customer satisfaction rating", "1,600+ 5-star reviews", "Fosway and IDC leader", "10+ years" and "Greenhouse increases recruiter efficiency by 36%". — [Compare page](https://www.greenhouse.com/compare)
- **[Verified]** Pro is "Best for: Operating across regions and business units". Plus is "Best for: Adding teams, locations or brands". — [Pricing](https://www.greenhouse.com/pricing)
- **[Verified]** Customer results cited on the ATS page: OBE ($1M forecasted annual savings), hipages (38% reduction in time-to-hire), Planet (30% more team capacity). Zapier is cited for Voice AI (228 recruiter hours saved). — [ATS page](https://www.greenhouse.com/ats); [Homepage](https://www.greenhouse.com/)
- **[Verified]** Language selector options: English (US), English (UK) and Deutsch, which signals US, UK and DACH go-to-market focus. — [Pricing page footer](https://www.greenhouse.com/pricing)

### Inferences
- **[Assumption]** The site's localisation (US, UK, DE), its US-centric DEI tooling (EEOC) and its region-specific launches (Australia with SEEK) suggest Africa is not a targeted go-to-market region. African employers on Greenhouse are likely multinational, NGO or VC-backed organisations, for example the pawaPay, NewGlobe and Acumen job boards captured by the sibling candidate-side researcher in `screens/candidate-greenhouse-*.png`.

### Gaps
- No regional customer breakdown or Africa customer count is published.

---

## 17. Africa-specific relevance: regions, data residency, GDPR/compliance tools, international job boards

### Takeaway
Greenhouse is hosted on AWS with US-centred processing. EU and UK data moves under the EU-US Data Privacy Framework and SCCs, and no public EU-only or Africa data-residency option was found. It has strong GDPR tooling (consent, single-purpose consent, demographic consent, certifications), multilingual job boards and global EOR partners (Deel). However, there are no integrations with African job boards (Jobberman, BrighterMonday, Fuzu, Careers24, PNet), no African-language support, and Real Talent ID verification relies on CLEAR, whose African coverage is unconfirmed.

### Cited Findings
- **[Verified]** Infrastructure is described as a "multi-tier network environment and computing infrastructure by Amazon Web Services". Cross-border transfers are "subject to EU-US DPF, UK Extension to the EU-U.S. DPF or Swiss-US DPF". Audits cover SOC 1 Type 2 and SOC 2 Type 2. Certifications: ISO 27001:2022, ISO 27701:2019 and ISO 42001:2023. Regulations: GDPR, CCPA/CPRA, PCI DSS and "other national and international privacy frameworks". Features: SSO, SCIM, audit log API, "permissions approvals", 24/7/365 SOC, annual penetration tests and a bug bounty. — [Security page](https://www.greenhouse.com/security)
- **[Reported]** Greenhouse describes itself as "a cloud services provider located in the United States". It relies secondarily on SCCs for transfers. — [Greenhouse careers-page privacy notice](https://job-boards.greenhouse.io/greenhouse/jobs/7779134) (search snippet); [GDPR blog](https://www.greenhouse.com/blog/our-greenhouse-readiness-plan-for-general-data-protection-regulation-gdpr-1)
- **[Reported]** A March 2024 UK subprocessor list noted "Additional country of processing – Germany" for hosting infrastructure. A Notetaker FAQ references "EU-silo customers", which suggests some EU-local processing option, but no public data-residency product page was found. — [Subprocessors (UK, Mar 2024)](https://www.greenhouse.com/uk/subprocessors-in-use-march-8-2024) (search snippet, may be stale); [Notetaker Data Processing FAQ](https://support.greenhouse.io/hc/en-us/articles/55088003943323-Greenhouse-Notetaker-Data-Processing-FAQ) (search snippet)
- **[Verified]** GDPR-relevant controls are on all tiers: single-purpose consent, demographic data consent, EEOC data management and the bulk email update tool. Configurable restricted file settings and session time-outs are Pro only. — [Pricing](https://www.greenhouse.com/pricing)
- **[Reported]** Greenhouse has a GDPR overview article in its help centre. — [GDPR overview](https://support.greenhouse.io/hc/en-us/articles/360001636492)
- **[Verified]** The ATS page promotes "multilingual job boards". The integrations directory filters by "Regions" and "Languages". Deel is a Preferred Partner for global hiring and pay. — [ATS](https://www.greenhouse.com/ats); [Integrations directory](https://integrations.greenhouse.com/)
- **[Reported]** No Greenhouse integration with Jobberman, BrighterMonday, Fuzu, Careers24 or PNet was found. Jobzyn, a partner listing EMEA as a region, can dispatch posts from Greenhouse. — [Jobzyn listing](https://greenhouse.com/integrations/jobzyn) (search snippet); negative result from a targeted search on 2026-12-14
- **[Verified]** Real Talent identity verification runs "through CLEAR®… using biometric and government ID verification". The Persona integration is an alternative. — [Real Talent](https://www.greenhouse.com/product-features/greenhouse-real-talent); [Release notes Feb 2026](https://support.greenhouse.io/hc/en-us/articles/47028491519387-Release-notes-February-2026)
- **[Verified]** The site is offered only in English (US), English (UK) and Deutsch. — [Pricing page footer](https://www.greenhouse.com/pricing)

### Inferences
- **[Assumption]** For African businesses, the main Greenhouse weaknesses Marthire can target are:
  1. Opaque USD quote-based pricing that SMEs cannot self-serve.
  2. No African job-board distribution (for example, Jobberman, BrighterMonday, Fuzu, PNet, Careers24, MyJobMag).
  3. No WhatsApp channel; texting is a Plus-tier partner integration.
  4. US/EU data processing with no African residency, which matters under Nigeria's NDPA 2023, Kenya's DPA 2019 and South Africa's POPIA cross-border rules.
  5. US-centric DEI reporting (EEOC) with no South African Employment Equity support.
  6. ID verification via CLEAR with unclear African ID coverage.
  7. No French, Portuguese, Arabic or Swahili UI localisation.
- **[Assumption]** For international organisations (NGOs, DFIs) operating in Africa, Greenhouse's strengths (structured hiring, approvals with two-stage budget gating, audit log, SSO/SCIM, ISO certifications) are exactly what donors and compliance teams require. Marthire must match these governance basics to compete for that segment.

### Gaps
- No authoritative public statement on hosting regions (US-only versus an EU silo) or African data-residency options. Confirmation would need Greenhouse's DPA or trust portal (https://www.greenhouse.com/security links to a trust portal that was not opened).
- No information on support hours or coverage for African time zones, local partners or resellers in Africa, or local-currency invoicing.
- The supported list of job-board regions in the integrations directory (the "Regions" filter for Africa) was not filtered and inspected because the site began refusing automated connections.

---

### Note on MyGreenhouse (candidate side, brief)
- **[Verified]** MyGreenhouse is the candidate-side network and profile. Job seekers "share their full professional story", can mark one application a month as a "Dream Job", and opt in to being recommended to employers. The network has "6M+" job seekers. Employers see candidate-facing stages through MyGreenhouse, configurable per department and job. — [Sourcing page](https://www.greenhouse.com/sourcing); [Ecosystem release](https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop); [Interview plan overview](https://support.greenhouse.io/hc/en-us/articles/115002194903-Interview-plan-overview). Covered in depth by the candidate-side researcher.
