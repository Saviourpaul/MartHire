# Candidate / job-seeker experience on Workable and Greenhouse (benchmark for Marthire)

Research date: 14 December 2026. Method: live public pages opened with Playwright (Chrome channel, headless), at desktop (1440 px) and mobile (375 px, Android Chrome user agent, touch on) widths. Form fields were read from DOM labels and attributes. Vendor help-centre, product and newsroom pages were read with WebFetch or WebSearch. No account was created, nobody logged in, no field was typed into, no file was uploaded and no application was submitted. Cookie banners were dismissed with "Decline all" where one was offered.

Evidence labels used below:
- **Verified**: observed live on the named public page on 14 Dec 2026.
- **Reported**: stated in vendor documentation or marketing (vendor claims, not independently tested).
- **Assumption**: my inference.

Live pages used:
- **Workable, company career pages (apply.workable.com):**
  - Kuda Technologies (Nigerian fintech), https://apply.workable.com/kuda/, 3 open jobs. Job used for the detail and form views: "Senior Data Analyst", Hybrid, Lagos, https://apply.workable.com/kuda/j/E7B7CA3E98/ and its `/apply/` tab.
  - Helium Health (Nigerian health-tech), https://apply.workable.com/helium-health/. Its 4 jobs include a "Join our Talent Network" posting.
- **Workable, cross-company job search (jobs.workable.com):** home page, Lagos search, and one job view for Tetra Maritime, "Associate, Global Admin (Lagos)".
- **Greenhouse, company job boards:**
  - pawaPay (pan-African payments, EU-hosted board), https://job-boards.eu.greenhouse.io/pawapay. Job used: "Country Operations Associate - Tanzania", /jobs/4981187101.
  - NewGlobe (education, Nigeria), https://job-boards.greenhouse.io/newglobesandbox.
  - Acumen (international impact investor/NGO), https://job-boards.greenhouse.io/acumen. Job used: "Executive Assistant (Associate), OCEO", NYC, /jobs/8958822002.
- **Greenhouse, MyGreenhouse:** the sign-in page at https://my.greenhouse.io/users/sign_in, reached from the job-board "Create alert" link.

Screenshots are saved in `docs/research_notes/Recruitment platform competitive review/screens/` as `candidate-<platform>-<company>-<view>-<desktop|mobile>.png` (the full list is in the final section).

Caveat on location: the test machine's IP address resolved to Lagos, Nigeria. jobs.workable.com showed "Latest jobs near you" for Lagos and pre-filled the address "Lagos, Nigeria" and the phone prefix +234 in its forms (Verified). Some UI therefore reflects geo-IP defaults, which is directly relevant to Marthire's African users.

---

## 1. Candidate accounts: does a candidate account exist, and what does it hold?

### Takeaway
Both vendors now run an optional, free, cross-employer job-seeker account on top of guest (account-less) applications: **Workable's "Jobs by Workable" job seeker profile** at jobs.workable.com and **Greenhouse's MyGreenhouse** at my.greenhouse.io / my.greenhouse.com. Applying on a company career page needs no account on either platform (Verified). MyGreenhouse is the more developed candidate product: it has a profile, one-click autofill, recommendations, alerts, application tracking with employer-shared statuses and tasks, a "Dream Job" flag and CLEAR identity verification. Workable's profile is mainly a job-board account (saved jobs, applied jobs, alerts) that also feeds Workable's recruiter sourcing tools by default.

### Cited Findings
**Workable**
- **Verified:** jobs.workable.com shows a "Log in / Sign up" button in the header. The help link goes to the job-seeker help centre category "Your Application Profile". Source: https://jobs.workable.com/
- **Verified:** neither the Kuda career page nor its application form has any login or account prompt. The form is a guest form ending in "Submit application". Source: https://apply.workable.com/kuda/j/E7B7CA3E98/apply/
- **Reported:** to register a profile, the candidate clicks **Save Profile** to get an emailed **magic link**, or continues with **Google, LinkedIn or Microsoft**. The profile opens from the avatar menu → My Profile. Source: https://jobseekers.workable.com/hc/en-us/articles/14461189592087 (search snippet; the help centre returns a Cloudflare bot challenge to automated browsers, so the page could not be read in full)
- **Reported:** only applications submitted **on jobs.workable.com while signed in** appear under "Applied Jobs". Applications made on company career pages (apply.workable.com/<company>) are not listed. Source: https://jobseekers.workable.com/hc/en-us/articles/14461189592087 (snippet)
- **Reported:** sign-up can include an opt-in to email notifications about new matching jobs, editable later on the Settings page. Source: https://jobseekers.workable.com/hc/en-us/articles/14491314939671 (snippet)
- **Reported:** sharing the profile with Workable's **sourcing tools (recruiters) is ON by default**. Opting out removes the profile from those tools. Source: https://jobseekers.workable.com/hc/en-us/articles/14491314939671 (snippet)

**Greenhouse**
- **Verified:** the MyGreenhouse sign-in page reads "Apply for what's next. Search smarter, apply faster and take control of your job search with MyGreenhouse." It has one Email field and a "Send security code" button (passwordless), or "continue with" **Google / Apple / LinkedIn**. Small print says that continuing means agreeing to the Greenhouse Privacy Policy and the MyGreenhouse User Agreement. A separate link serves employer users. Source: https://my.greenhouse.io/users/sign_in?job_board=pawapay&source=job_alert_post
- **Reported:** sign-in is password-free with a single-use, time-limited security code. Accounts are not created automatically. A candidate may already have one from a job alert, autofill, application tracking or a CLEAR verification. Changing the account email requires creating a new account. Source: https://support.greenhouse.io/hc/en-us/articles/43418495049499-MyGreenhouse-FAQ-for-Candidates
- **Reported:** the profile can hold a resume, contact information, employment history, education, skills, online profiles, work preferences, voluntary self-identification and an "About you" section. Only the email is required. Only **one resume** is supported, PDF is recommended, and parsing "can make mistakes", so candidates should review it. Source: https://support.greenhouse.io/hc/en-us/articles/43418495049499-MyGreenhouse-FAQ-for-Candidates
- **Reported:** work preferences cover location, willingness to relocate, work type, employment type and languages. The vendor says "Greenhouse never sells your data." It claims 110,000 MyGreenhouse job seekers hired and 5,000+ companies hiring with MyGreenhouse. Source: https://www.greenhouse.com/for-job-seekers
- **Reported:** "millions of job seekers" have built MyGreenhouse profiles. Greenhouse's employer-facing page cites a database of 1.5M+ job seekers (Aug 2025). Sources: https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop (15 Oct 2026); https://www.greenhouse.com/uk/product-features/mygreenhouse-jobs
- **Reported:** **Dream Job** lets a candidate flag one application per month as their top choice. The flag cannot be undone or moved, and recruiters see Dream Job applicants at the top of their list. TIME named it one of its Best Inventions of 2025. Sources: https://www.greenhouse.com/for-job-seekers; Oct 2026 newsroom release above.
- **Reported:** CLEAR identity verification (government ID check plus selfie with liveness detection, and device/network signals) is completed inside MyGreenhouse. The candidate must create a free MyGreenhouse account to complete a request. It is available on the Plus and Pro tiers and has been described as beta. Sources: https://support.greenhouse.io/hc/en-us/articles/40497797083419-CLEAR-FAQ-for-candidates; https://www.greenhouse.com/newsroom/greenhouse-and-clear-announce-partnership-to-enable-candidate-verification

### Inferences
- Both vendors converged on "guest apply plus an optional portable profile". Greenhouse ties the account to the ATS more tightly (statuses, tasks, verification). Workable's account stays close to the job board.
- Passwordless sign-in (Workable magic link, Greenhouse email code) plus social sign-in is the 2026 baseline. Greenhouse offers Apple. Workable offers Microsoft. **Assumption:** for Marthire's African audience, email-code login suits shared or low-end devices, and **Assumption:** an SMS/WhatsApp OTP option would be a differentiator that neither vendor offers for candidate login (none was observed or documented).
- Workable's default-on sharing of profiles to recruiter sourcing is a privacy-sensitive default. Marthire could make sourcing visibility opt-in to stand out under NDPA/POPIA/GDPR.

### Gaps
- I could not view the logged-in UI of either portal (no accounts may be created). Profile screens, dashboards and settings are described from documentation only.
- The jobseekers.workable.com help centre blocks automated browsers with a Cloudflare challenge, which I did not bypass. Workable job-seeker details therefore come from search-result snippets of those articles.

---

## 2. Profile, CV upload and parsing, autofill, LinkedIn/Indeed apply, and profile reuse across employers

### Takeaway
Both application forms open with an **autofill box**. Workable's says "AUTOFILL APPLICATION – Import resume from ▾" and parses an uploaded CV into the form. Greenhouse's is an "Autofill my application" button tied to MyGreenhouse (Quick Apply). Greenhouse's resume and cover-letter fields also offer **Dropbox, Google Drive and "Enter manually"**. Reuse across employers works only through each vendor's own account: MyGreenhouse autofill on any Greenhouse-hosted form, and the Workable profile on jobs.workable.com.

### Cited Findings
**Workable**
- **Verified:** the top of the Kuda form has the box "AUTOFILL APPLICATION – Save time by importing your resume in one of the following formats: .pdf, .doc, .docx, .odt, or .rtf" with a dropdown button "Import resume from". Opening it showed "My computer" plus two more options still loading as skeletons, which are probably cloud sources (not confirmed). Source: https://apply.workable.com/kuda/j/E7B7CA3E98/apply/ (screenshot candidate-workable-kuda-import-resume-menu-desktop.png)
- **Verified:** each form section (Personal information, Profile, Details) has its own **"Clear"** link to reset what autofill entered. Source: same page.
- **Verified:** the Resume file input accepts `.pdf,.doc,.docx,.odt,.rtf`. The optional Photo field accepts `.jpg,.jpeg,.gif,.png`. Both are drag-and-drop zones ("Choose file or drag and drop here"). Source: same page (DOM `accept` attributes).
- **Verified:** jobs.workable.com runs the same autofill box inside its own application overlay. Source: https://jobs.workable.com/view/3U8iofBkRe2gtjU1EGYShh/... (screenshot candidate-workable-jobsworkable-applynow-desktop.png)
- **Reported:** Workable offers **Apply with LinkedIn** (candidates start an application from their LinkedIn profile data) and **Apply with SEEK** (prefill from the candidate's SEEK profile, with consent). Neither button appeared on the Kuda form, so both are employer-enabled options. Sources: https://resources.workable.com/backstage-at-workable/new-linkedin-integration-features-are-available/; https://help.workable.com/hc/en-us/articles/115013336568-Integrating-with-Seek
- **Reported:** Workable markets its forms as mobile-friendly, with "one-click applications" and resume auto-fill. Source: https://www.workable.com/hiring-made-easy (per search summary)

**Greenhouse**
- **Verified:** the pawaPay form header reads "Apply for this job – * indicates a required field" with an **"Autofill my application"** button (lightning icon). In a logged-out headless session, clicking it opened no visible dialog or popup within 4 s (probably a sign-in flyout or a blocked popup). Source: https://job-boards.eu.greenhouse.io/pawapay/jobs/4981187101
- **Verified:** the Resume/CV and Cover Letter fields each offer four buttons: **Attach, Dropbox, Google Drive, Enter manually** (paste text), with the note "Accepted file types: pdf, doc, docx, txt, rtf". Source: same page.
- **Reported:** clicking "Autofill my application" the first time asks the candidate to upload a resume. The form is filled for review and the data is saved to the MyGreenhouse profile, so later applications at any Greenhouse-hosted company are autofilled "with one click". Source: https://support.greenhouse.io/hc/en-us/articles/43418495049499-MyGreenhouse-FAQ-for-Candidates
- **Reported:** candidates can **apply directly from MyGreenhouse** to Greenhouse-hosted posts with profile data pre-filled. Source: https://www.greenhouse.com/product-features/apply-directly-from-mygreenhouse (per search summary)
- **Reported:** LinkedIn applications come in through **LinkedIn Apply Connect / Easy Apply**, available to all Greenhouse Recruiting users at no extra cost. Applicants are tagged with the source "LinkedIn". The legacy "Apply with LinkedIn" button on the board has been retired. Sources: https://support.greenhouse.io/hc/en-us/articles/17073067102747-LinkedIn-Apply-Connect-integration; https://support.greenhouse.io/hc/en-us/articles/201794284-Apply-with-LinkedIn-integration
- **Reported:** Greenhouse's internal resume parser fails for files over 2.5 MB and may parse only partially. Source: https://support.greenhouse.io/hc/en-us/articles/200989175-Unsuccessful-resume-parse
- **Reported:** applications made through LinkedIn, Indeed or other third-party sites may not appear in MyGreenhouse tracking. Source: MyGreenhouse FAQ (above).

### Inferences
- The shared pattern is an "autofill from CV" box at the top of the form plus per-field editing. Greenhouse's "Enter manually" (paste text) option for resume and cover letter is a useful low-bandwidth or no-file fallback that Marthire should copy. Many African candidates apply from phones with no CV file at hand.
- Neither vendor showed an "Apply with LinkedIn" button on the boards I sampled. LinkedIn apply now happens on LinkedIn (Easy Apply) rather than on the career page.

### Gaps
- I could not confirm the full option list in Workable's "Import resume from" menu (the options were still loading as skeletons) or how good the CV parsing is.
- No public documentation of an "Apply with Indeed" flow on Greenhouse boards was found.

---

## 3. Job discovery: company career pages, cross-company search and filters

### Takeaway
On both platforms the company page is a single-column, text-first list of jobs grouped by department. Greenhouse boards add a **keyword Search box** plus, on some boards, **Department and Office dropdowns** (Verified). Workable's small-company pages showed no filters (Verified). For cross-company search, Workable has a public, SEO-indexed job board (**jobs.workable.com**) with keyword plus location search, geo-IP "jobs near you", filters for date posted, workplace type, employment type and experience level, and now an "Use in ChatGPT or Claude" AI-assistant entry point. Greenhouse's cross-company **MyGreenhouse Jobs** sits behind sign-in (Verified: the logged-out my.greenhouse.io redirects to sign-in) and is reported to filter by date posted, salary and work type.

### Cited Findings
**Workable**
- **Verified:** Kuda's career page has the H1 "Careers at Kuda", a short company blurb, a "View jobs" anchor button and "Open Positions" as a plain list. Each row shows the title plus a workplace badge (Hybrid / On-site), department and location, e.g. "Information Systems Administrator (Abuja) – On-site · Tech · Full time · Abuja, Federal Capital Territory, Nigeria". With 3 jobs there was **no search box or filter** on the page. Footer: privacy-notice link, "View website", "Help" (to jobseekers.workable.com), "Accessibility" (to Workable's accessibility statement), "Cookie settings", "Powered by Workable" (linking to jobs.workable.com with utm tags). Source: https://apply.workable.com/kuda/ (mobile capture)
- **Verified:** Helium Health publishes a **"Join our Talent Network"** pseudo-job, a common Workable pattern for general applications or talent pooling. Source: https://apply.workable.com/helium-health/ (job list via the Workable public widget API)
- **Verified:** the jobs.workable.com home page has the H1 "Find a job with Workable" and the subtitle "Search thousands of job openings from global companies hiring right now. Remote or office-based…". It offers two search inputs ("Job title or keyword", "City or country") plus "Search jobs", and "Search jobs directly in your favorite AI assistant – Explore options". "Popular searches" chips are localised to Nigeria (Customer Service, Dangote, Data Analyst, Executive Administrator, Accountant, Intern…), and the "Latest jobs near you" cards show Lagos jobs. Each card shows title, company, workplace type, location, department, employment type and "Posted today / 3 months ago". There are "Show more jobs" and "Skip to the end of the job list" accessibility links. Source: https://jobs.workable.com/
- **Verified:** jobs.workable.com uses SEO landing URLs such as `/search/nigeria/data-analyst-jobs` and company pages `/company/<id>/jobs-at-<company>`. The footer includes "Use in ChatGPT or Claude", "DSA" (EU Digital Services Act page), Terms and Privacy. Source: https://jobs.workable.com/
- **Verified:** a jobs.workable.com job view shows title, company, chips (On-site · Lagos · department · Full-time · "Posted today"), "Share job", "Apply now", Description and Requirements, a company "Visit website" panel and "Similar jobs" cards. Source: https://jobs.workable.com/view/3U8iofBkRe2gtjU1EGYShh/associate%2C-global-admin-(lagos)-in-lagos-at-tetra-maritime
- **Verified:** the jobs.workable.com search results for `?location=Lagos, Nigeria` show "174 jobs" as a single-column list of cards (logo, title, "at <company>", workplace type, location, department, employment type, "Posted N days ago"), with a sticky keyword plus location bar and a "Scroll to top" button. The list includes **stale postings** ("Posted 2 years ago", Rentokil Initial). Source: https://jobs.workable.com/search?location=Lagos%2C+Nigeria (screenshot candidate-workable-jobsworkable-search-desktop.png)
- **Verified:** on mobile, the search page has a location chip ("Lagos, Nigeria") and a **"Filters"** button that opens a sheet with:
  - **Date posted:** Last 24 hours / Last week / Last month / Any time
  - **On-site/Hybrid/Remote**
  - **Employment type:** Full-time / Part-time / Contract / Temporary / Other
  - **Experience:** Internship / Entry level / Associate / Mid-Senior level / Director / Executive

  The sheet ends with "Clear filters" and "Show results". No salary or department filter was shown. Source: same URL at 375 px (screenshot candidate-workable-jobsworkable-search-filters-mobile.png)
- **Reported:** Workable sends job-recommendation emails that advertise employers' jobs to job seekers. Source: https://resources.workable.com/?p=92716 (title per search)

**Greenhouse**
- **Verified:** the pawaPay board has the H1 "Current openings at PawaPay", a **"Create a Job Alert"** card ("Level-up your career by having opportunities at PawaPay sent directly to your inbox. Create alert"), a **Search** box (`#keyword-filter`), a count ("5 jobs") and jobs grouped under department H3s (Africa Operations, People Ops, Treasury). Each row shows only title and location. Source: https://job-boards.eu.greenhouse.io/pawapay
- **Verified:** NewGlobe's board adds **Department** and **Office** select filters next to Search. Source: https://job-boards.greenhouse.io/newglobesandbox
- **Verified:** Acumen's board shows Search only. So the Department/Office filters are configured per board (or appear automatically above a certain number of jobs, an Assumption). Source: https://job-boards.greenhouse.io/acumen
- **Verified:** "Create alert" links to `my.greenhouse.io/users/sign_in?job_board=<board>&source=job_alert_board` (or `…job_alert_post` from a job page). Job alerts therefore require a MyGreenhouse login. Source: pawaPay board.
- **Reported:** MyGreenhouse Jobs is "a centralized job board" listing only companies that hire with Greenhouse, pulled from employers' public external boards (internal boards excluded). Candidates search in MyGreenhouse and then apply through the employer's existing board. Sources: https://www.greenhouse.com/uk/product-features/mygreenhouse-jobs; https://support.greenhouse.io/hc/en-us/articles/38110627059099-Coming-soon-MyGreenhouse-Jobs (snippet)
- **Reported:** discovery filters include **date posted, salary and work type**. Recommendations draw on resume, work history, education, preferences, searches and past applications, and candidates can rate them thumbs up or down. Roles already applied to or dismissed do not reappear. Sources: https://www.greenhouse.com/for-job-seekers; MyGreenhouse FAQ.

### Inferences
- Workable's public job board is a real SEO and traffic channel (localised popular searches, city/role landing pages, AI-assistant integration). Greenhouse keeps discovery inside the logged-in MyGreenhouse. For Marthire, a public, indexable, location-aware job board with Nigeria/Kenya/SA landing pages is table stakes against Workable.
- Neither company page offers rich filters (salary, remote, experience level) by default. **Assumption:** Marthire could stand out with richer filtering and salary display on career pages.

- **Verified:** the logged-out root https://my.greenhouse.io/ redirects straight to the MyGreenhouse sign-in page. There is **no public, logged-out job search** on MyGreenhouse, unlike jobs.workable.com. Source: https://my.greenhouse.io/ (screenshots candidate-greenhouse-mygreenhouse-home-*.png)

### Gaps
- The MyGreenhouse Jobs UI is only visible behind login, so it was not viewed. The desktop filter UI on jobs.workable.com did not render as a visible panel in the full-page capture; the filter options were read from the mobile sheet.

---

## 4. Job detail page and application form

### Takeaway
**Workable** splits the job into two tabs, **OVERVIEW | APPLICATION**, on a branded page. The form is one page in three sections (Personal information / Profile / Details) with required custom questions as **YES/NO segmented buttons** (knockout-style). **Greenhouse** puts the description and the form on **one long page**: an "Apply" button at the top jumps down to "Apply for this job". Custom questions use "Select…" dropdowns. Both are one-step, single-page forms with no wizard. EEO/self-ID appears only for US jobs on both platforms. Privacy is handled by a link to the employer's privacy notice, not a consent checkbox, on the forms I sampled.

### Cited Findings: Workable form (Kuda, Senior Data Analyst)
- **Verified:** header shows the company logo, job title, "Hybrid" and "Lagos, Lagos, Nigeria", then the tabs OVERVIEW / APPLICATION. The overview has a "Share this job" button and sections Description / Requirements / Benefits, ending with "Apply for this job". Source: https://apply.workable.com/kuda/j/E7B7CA3E98/
- **Verified, fields in order** (* = required per DOM):
  1. *First name
  2. *Last name
  3. *Email
  4. *Phone, with a country-code picker defaulting to **+234** and the helper text "The hiring team may use this number to contact you about this job."
  5. *Address, prefilled "Lagos, Nigeria" by geo-IP, with the helper "Include your city, region, and country…"
  6. Photo (Optional)
  7. Profile → Summary (Optional) textarea
  8. *Resume upload
  9. Details → Cover letter (Optional) textarea
  10. Six required screening questions:
     - "Do you have your NYSC certification?" (YES/NO)
     - "≥5 years as Quantitative/Data Analyst…?" (YES/NO)
     - "hands-on SQL…?" (YES/NO)
     - "What is your Net salary expectation per month?" (text)
     - "current notice period/availability?" (text)
     - "family or friends currently working at Kuda?" (YES/NO), plus a follow-up text field "If Yes, please provide their name… If no, please indicate N/A"

  The page ends with "Submit application", shown visually disabled until the form is valid, and "Learn how Kuda Technologies Ltd collects and processes your personal data in the privacy notices page." Source: https://apply.workable.com/kuda/j/E7B7CA3E98/apply/
- **Verified:** there is **no consent checkbox**, EEO section or CAPTCHA widget on this Nigerian job. The conditional follow-up question is shown always rather than conditionally ("If yes… if no indicate N/A"), which suggests the form builder has limited conditional logic or the employer did not use it (Assumption).
- **Verified:** the jobs.workable.com application overlay ("Apply for <title> at <company>" with Cancel / Submit application in a sticky header) asks for First/Last name, Email, **Headline (Optional)**, Phone (Optional, +234 default) and Address (Optional, prefilled). This is a lighter, job-board-specific field set. Source: jobs.workable.com job view → "Apply now".
- **Verified:** the viewport meta allows zoom (`maximum-scale=4`) on apply.workable.com. jobs.workable.com sets `maximum-scale=1`, which blocks pinch-zoom, an accessibility issue (WCAG 1.4.4 concern). Sources: DOM meta of both pages.
- **Reported:** EEO/OFCCP self-ID is **US jobs only**, enabled by an admin. Applicants are offered the voluntary survey **right after applying**, and skipping it triggers a reminder email. Sourced candidates do not get it. Sources: https://help.workable.com/hc/en-us/articles/115011841267; https://help.workable.com/hc/en-us/articles/360056592054

### Cited Findings: Greenhouse form (pawaPay, Country Operations Associate - Tanzania)
- **Verified:** top of page: "Back to jobs", H1 title, location pin "Tanzania", a purple **Apply** button (anchor to the form), then the full description. A "Create a Job Alert" card follows, then "Apply for this job". Source: https://job-boards.eu.greenhouse.io/pawapay/jobs/4981187101 (screenshot candidate-greenhouse-pawapay-jobdetail-form-desktop.png)
- **Verified, fields:**
  1. *First Name (`autocomplete=given-name`)
  2. *Last Name (`family-name`)
  3. Preferred First Name
  4. *Email (`autocomplete=email`)
  5. Phone fieldset: *Country (searchable picker) and *Phone
  6. *Location (City), with a **"Locate me"** geolocation link
  7. Resume/CV and Cover Letter (Attach / Dropbox / Google Drive / Enter manually; pdf, doc, docx, txt, rtf). Both are optional on this job.
  8. LinkedIn Profile
  9. Website/Github page
  10. Required custom questions as "Select…" dropdowns: "Are you currently based in Tanzania and authorised to work in Tanzania?*" and "Do you have experience in administration, operations…?*", plus the text field "What is your expected monthly salary in USD?*"

  The page ends with "Submit application" and "Powered by Greenhouse". There is no consent checkbox. Source: same page.
- **Verified:** on the Acumen US job, the form is shorter: First, Last, Email, Country, Phone, Resume, "Why Acumen? (150 WORDS MAX)" textarea, a required textarea on schedule-management experience (200 words max), and a required dropdown "Are you permanently authorized to work in the United States?". Source: https://job-boards.greenhouse.io/acumen/jobs/8958822002 (mobile capture)
- **Verified, via the public Job Board API:** for the Acumen London job, the questions include a required Resume/CV (file or textarea), required custom questions on London residence, UK work authorisation and whether the salary range (£46,000–£49,000 plus bonus) meets expectations, and an optional start date. Hidden location questions are Latitude/Longitude/Location. `data_compliance` is type "gdpr" with `requires_consent: false`, and `compliance`/`demographic_questions` are null (no EEO on a UK job). Source: https://boards-api.greenhouse.io/v1/boards/acumen/jobs/8964305002?questions=true
- **Reported:** Greenhouse's GDPR setup lets employers choose a legal basis. With "explicit consent", candidates must tick a consent checkbox for processing and/or retention during application, and the consent text is **not configurable**. Data retention periods and consent-extension emails are configurable. Candidates who do not give consent within 30 days are queued for deletion. Sources: https://support.greenhouse.io/hc/en-us/articles/360061849112-GDPR-features-overview; https://support.greenhouse.io/hc/en-us/articles/360042147632-Edit-your-legal-basis-for-GDPR (via search summary)

### Both forms: steps, time and mobile
- **Verified:** both are **single-page, single-step** forms. Workable's has 3 visual sections. Greenhouse's is one continuous form below the job description.
- **Verified:** on mobile (375 px), both collapse to a single column with full-width inputs. Workable keeps the OVERVIEW/APPLICATION tabs under the header. Greenhouse's mobile job page is long because the whole description precedes the form; the "Apply" button jumps to the form. (Screenshots: candidate-workable-kuda-*-mobile.png, candidate-greenhouse-pawapay-jobdetail-form-mobile.png, candidate-greenhouse-acumen-jobdetail-form-mobile.png.)
- **Assumption, time to complete:** about 3–6 minutes for the Kuda form with a ready CV file (8 standard inputs plus 6 required screening answers, with autofill). About 3–5 minutes for the pawaPay form (8 standard plus 3 required questions). Free-text essay questions like Acumen's (150–200 words) push this to 10+ minutes. These are estimates, not measured.

### Inferences
- Knockout-style screening questions (YES/NO on certifications, experience, work authorisation) are standard on both. Workable renders them as large tappable segmented buttons, which are more mobile-friendly than Greenhouse's dropdowns (Assumption).
- Neither vendor collected explicit GDPR consent on the African/UK jobs sampled. Both rely on a privacy-notice link (legitimate interest). Marthire should support per-jurisdiction consent (Nigeria NDPA, Kenya DPA, South Africa POPIA) as configurable checkboxes.
- Geo-IP defaults (phone +234, address prefilled on Workable; "Locate me" on Greenhouse) lower friction for African candidates. Marthire should default country and phone prefix from the device or IP.

### Gaps
- File-size limits for candidate uploads were not shown on either form. Greenhouse's parser limit (2.5 MB) is an internal recruiter-side figure.
- I could not see validation, error states or the confirmation screen without submitting.
- **Bot protection:** on Greenhouse, the Acumen form DOM contains a hidden `g-recaptcha-response` textarea, so **invisible Google reCAPTCHA** is present (Verified, https://job-boards.greenhouse.io/acumen/jobs/8958822002, desktop). No CAPTCHA widget was visible on the Workable forms before interaction. What happens on submit was not observed.

---

## 5. After applying: confirmation, status tracking, notifications, candidate portal

### Takeaway
On **Workable** the candidate gets a **confirmation email** whose footer link lets them **withdraw**, but there is no status portal for career-page applications. Only jobs.workable.com applications made while signed in appear in "Applied Jobs". **Greenhouse** auto-adds Greenhouse-hosted applications to **MyGreenhouse "Applications"**, where employers can opt in to share Active/Inactive status, MyGreenhouse stages and **tasks** (availability, self-scheduling, tests, forms, surveys, ID verification). Offers and document collection are not part of either candidate portal.

### Cited Findings
- **Reported (Workable):** "Shortly after submitting the application, you will receive a confirmation email". The **withdraw link is at the bottom** of that email, and withdrawal removes the candidate's data from the company's Workable account. Withdrawal is **not possible** once the candidate has moved forward or been evaluated. Workable support may not be able to help because "that company controls your submitted data". Sources: https://jobseekers.workable.com/hc/en-us/articles/360035738274; https://jobseekers.workable.com/hc/en-us/articles/360033717913-Application-Process (snippets)
- **Reported (Workable):** Workable publishes an application-acknowledgement email template for employers, which implies the email content is employer-customisable. Source: https://resources.workable.com/application-acknowledgement-email-template
- **Reported (Greenhouse):** applications to Greenhouse-hosted jobs are added **automatically** to the candidate's MyGreenhouse account. Employers choose to share **status, tasks or both** (Configure > MyGreenhouse). Applications are "active" by default and become **inactive after rejection**: when the rejection email is sent, or 4 days after the rejection date if no email was sent. **Candidates are not notified of the change** and only see it in the portal. Jobs with "MyGreenhouse stages" show "in process" or "inactive". Source: https://support.greenhouse.io/hc/en-us/articles/35745912017435-MyGreenhouse-Application-Tracking
- **Reported (Greenhouse):** tasks shown on the dashboard and the Applications page cover sharing availability, self-scheduling interviews, completing emailed tests, filling out forms, candidate-experience surveys and identity verification. Source: same article.
- **Reported (Greenhouse):** statuses visible to candidates are Active, Inactive (set by the company or the candidate) or "Not sharing updates". Moving an application to Inactive **does not withdraw it**. Source: MyGreenhouse FAQ.
- **Reported (Greenhouse):** "Greenhouse Verified" is promoted as a programme recognising companies that "respect candidates' time and keep them informed". Source: https://my.greenhouse.com/how-it-works

### Inferences
- Greenhouse's tracker is only as good as employer opt-in. Many employers will show "Not sharing updates" (Assumption). A Marthire design where status sharing is on by default, with granular stages and push/SMS/WhatsApp notifications, would improve on both. Neither vendor documents proactive status-change notifications to the candidate.

### Gaps
- I could not see the actual confirmation page or email content on either platform (that would require submitting).
- No candidate-side offer acceptance or document upload portal was documented for either vendor. Greenhouse's "fill out forms" task is the closest.

---

## 6. Saved jobs and job alerts

### Takeaway
Both vendors offer job alerts. Greenhouse's alerts start from a **"Create a Job Alert" card on every company board and job post** and require a MyGreenhouse login. Workable's alerts are part of the jobs.workable.com profile (email-notification opt-in at sign-up). **Saved jobs** are documented for Workable's profile, but no "save job" control was visible on the logged-out views.

### Cited Findings
- **Verified (Greenhouse):** the "Create a Job Alert" card appears on the board ("Level-up your career by having opportunities at <Company> sent directly to your inbox") and on each job ("Interested in building your career at <Company>? Get future opportunities sent straight to your email"). It links to MyGreenhouse sign-in. Sources: https://job-boards.eu.greenhouse.io/pawapay; /jobs/4981187101
- **Reported (Greenhouse):** alerts can be created from participating boards and posts, or from Jobs in MyGreenhouse. Keywords and frequency are customisable, alerts are managed under Jobs > Alerts, and receiving no email for a week means nothing new matched. Source: MyGreenhouse FAQ.
- **Reported (Workable):** sign-up includes an opt-in for emails about new matching jobs, editable in Settings. Deleting the profile also deletes "saved jobs and associated history and preferences". Source: https://jobseekers.workable.com/hc/en-us/articles/14491314939671 (snippet)
- **Verified (Workable):** company career pages (Kuda) had no job-alert or "follow company" control. The "Join our Talent Network" job (Helium Health) is the career-page substitute. Sources: https://apply.workable.com/kuda/; https://apply.workable.com/helium-health/

### Inferences
- Putting an alert sign-up on every company board is a growth loop that feeds Greenhouse's candidate network. Marthire can copy this and offer alerts by **email, SMS or WhatsApp** (Assumption: valuable in African markets where WhatsApp is the main channel).

### Gaps
- The saved-jobs UI on jobs.workable.com was not visible logged out. Whether MyGreenhouse has "saved jobs" separate from alerts is undocumented in the sources read.

---

## 7. Interview invitations and self-scheduling (candidate view)

### Takeaway
Both vendors send **emailed self-schedule links** that open a vendor-hosted page showing slots in the candidate's time zone. Greenhouse also lists self-schedule requests as tasks in MyGreenhouse. Rescheduling is employer-enabled on Greenhouse (up to 24 h before the interview) and supported on Workable. Workable has native **one-way (asynchronous) video interviews**. Greenhouse launched **Voice AI Interviewing** (May 2026), which gives every applicant a first interview.

### Cited Findings
- **Reported (Greenhouse):** the candidate opens the self-schedule link in the request email, picks a date on the calendar and a time from the list, and the interview is booked automatically, with invites sent to the interviewers and the candidate. It is limited to **single-interview stages** and slots **up to 30 days** ahead. If the employer enables "Allow candidates to reschedule self-scheduled interviews", the candidate can reuse the same link **up to 24 hours before** the interview. Cancelling a pending request deactivates the link. Sources: https://support.greenhouse.io/hc/en-us/articles/4409534677915-Send-a-self-schedule-request; https://support.greenhouse.io/hc/en-us/articles/4409526355739 (via search summary)
- **Reported (Greenhouse):** self-scheduling and availability-sharing requests show up as tasks in MyGreenhouse. Source: https://support.greenhouse.io/hc/en-us/articles/35745912017435-MyGreenhouse-Application-Tracking
- **Reported (Greenhouse):** with Voice AI Interviewing, every applicant gets a first interview with the same questions and criteria, and employers receive transcripts and "explainable evaluations". The release does not mention candidate notice or opt-out. Source: https://www.greenhouse.com/newsroom/greenhouse-launches-the-orchestrated-hiring-ecosystem-to-break-ais-hiring-doom-loop (15 Oct 2026)
- **Reported (Workable):** the self-schedule link in the email opens an **event page** with interview details (duration, location) and a booking form showing **available slots converted to the candidate's time zone**. Slots update in real time, already-taken slots cannot be double-booked, and candidates can **request more availability** from the event page. Google, Microsoft and Zoom integrations create video links. Sources: https://www.workable.com/features/automated-scheduling; https://resources.workable.com/backstage/halve-your-time-to-interview-with-interview-self-scheduling (via search summary)
- **Reported (Workable):** candidate self-rescheduling is supported (blog: "Self-rescheduling that respects everyone's time"). Source: https://resources.workable.com/?p=96712
- **Reported (Workable):** with one-way video interviews, candidates record on computer, tablet or phone with **no app download**. Camera and microphone are tested first. Employers set the number of takes (e.g. 3), and the candidate picks which take to submit. Parts can be recorded on different days and devices, and answers are sent only when the candidate chooses. Sources: https://help.workable.com/hc/en-us/articles/360044744194-What-is-the-Video-Interviews-candidate-experience; https://resources.workable.com/hiring-with-workable/video-interviews-faqs-for-hiring-teams

### Inferences
- **Assumption:** for Marthire's markets, one-way video that tolerates low bandwidth (resumable uploads, audio-only fallback) and scheduling pages with WhatsApp delivery and local time zones (WAT/EAT/SAST) would be meaningful improvements.

### Gaps
- I did not observe the scheduling pages live: they need a real invitation token.

---

## 8. Candidate communication: email/SMS, replies, surveys, accessibility

### Takeaway
Email is the primary channel on both. Workable has **native two-way texting** (premium) with a per-job sender number and STOP opt-out. Greenhouse offers texting through the built-in **"Texting, powered by Grayscale"** (SMS, international and **WhatsApp**) and partners such as TextUs. Greenhouse runs an **anonymous post-process candidate survey** 7 days after an application closes. Both vendors claim accessibility work. Workable publishes a WCAG 2.1 AA aim, and its job board blocks pinch-zoom (Verified).

### Cited Findings
- **Reported (Workable):** recruiters text candidates from Workable. Candidate replies land in the Workable Inbox and on the candidate timeline. Each job gets an **auto-generated sender number**, texting works only for active jobs, candidates opt out by replying STOP/UNSUBSCRIBE/CANCEL, and in some countries candidates reply through an appended **Response link**. Source: https://help.workable.com/hc/en-us/articles/360050039753 (via search summary)
- **Verified (Workable):** the form helper text under Phone says "The hiring team may use this number to contact you about this job." Source: Kuda apply form.
- **Reported (Greenhouse):** "Texting, powered by Grayscale" is a built-in, premium integration for SMS, international text and **WhatsApp**, one-off and bulk. Candidates can text a keyword (e.g., "JOBS") to a short code to explore and apply. Sources: https://www.greenhouse.com/integrations/grayscale-texting; https://support.greenhouse.io/hc/en-us/articles/21895696772251-Texting-powered-by-Grayscale (via search summary)
- **Reported (Greenhouse):** the candidate survey is emailed automatically **7 days after the application is closed** (hired or rejected). It is anonymous: Greenhouse cannot tie a response to a candidate and does not record the send date. It has nine default questions, and the email template is editable. In Greenhouse's benchmark, 74% of respondents answer favourably to "Overall, my interview experience was a positive one." Sources: https://support.greenhouse.io/hc/en-us/articles/201580309-Anonymized-candidate-survey-results; https://www.greenhouse.com/guidance/a-quick-guide-to-improving-candidate-experience-with-candidate-surveys (via search summary)
- **Reported (Workable):** Workable "aims to meet WCAG 2.1 level AA guidelines over time". The statement is undated, lists no known limitations and gives support@workable.com as the contact. Every career page footer links to it (Verified on Kuda). Source: https://workable.com/web-accessibility-statement
- **Verified (Workable):** good accessibility patterns observed: "Skip to the end of the job list" / "Skip to the start" links on jobs.workable.com, labelled inputs, and "(Optional)" text labels rather than asterisks only. The issue: the jobs.workable.com viewport meta sets `maximum-scale=1` (blocks zoom). Source: https://jobs.workable.com/
- **Verified (Greenhouse):** inputs have `<label>` associations and `autocomplete` tokens (given-name, family-name, email), required fields show a visible "*" with the legend "* indicates a required field", and the phone is grouped in a fieldset with legend "Phone". Source: pawaPay job form DOM.
- **Reported (Greenhouse):** Greenhouse says it follows WCAG 2.0 for standardised career sites (undated guidance). No current WCAG 2.1/2.2 statement was found. Source: https://www.greenhouse.com/guidance/inclusion-through-tech-how-to-attract-great-candidates-with-software-accessibility

### Inferences
- Greenhouse's WhatsApp-capable texting matters for African markets. Marthire should treat WhatsApp as a first-class candidate channel (alerts, scheduling links, status updates), not a premium add-on (Assumption).

### Gaps
- No independent accessibility audit of either vendor's candidate flow was found. One third-party "audit" article (disabilityworld.org) was judged unreliable (no methodology) and is not used.
- I could not determine whether candidates can reply to recruiter emails in a threaded portal on either vendor. Email replies appear to land in the recruiter's ATS inbox (Assumption).

---

## 9. Account management: data deletion, privacy controls, withdrawal

### Takeaway
On both platforms the **employer is the data controller** for applications. Candidates must ask the employer for access or deletion, and deleting the vendor account **does not withdraw or delete submitted applications**. Workable offers **self-serve withdrawal** (email link, before evaluation). Greenhouse has **no candidate-facing withdraw action**: "Inactive" in MyGreenhouse does not withdraw. Both let candidates delete their portal account.

### Cited Findings
- **Reported (Workable):** a candidate can request deletion of their data through an option at the bottom of the help page "How do I delete my personal data". Source: https://jobseekers.workable.com/hc/en-us/articles/360033720193-How-do-I-delete-my-personal-data (snippet)
- **Reported (Workable):** deleting the job-seeker profile (Settings) also deletes saved jobs, history and preferences, removes the profile from sourcing tools, cannot be undone, and does not affect submitted applications. Source: https://jobseekers.workable.com/hc/en-us/articles/14491314939671 (snippet)
- **Reported (Workable):** withdrawing through the confirmation-email link removes the candidate's data from the company's account, unless the candidate has already progressed or been evaluated. Source: https://jobseekers.workable.com/hc/en-us/articles/360035738274 (snippet)
- **Verified (Workable):** each career page and form links to the employer's own privacy notice page (`apply.workable.com/<company>/privacy_policies/`) and a "Cookie settings" control. The cookie banner offers "Decline all". Source: https://apply.workable.com/kuda/
- **Reported (Greenhouse):** account deletion path is account icon > Account > edit > Delete account. It removes the MyGreenhouse profile, preferences, alerts and application history in MyGreenhouse, but does **not** withdraw applications. Access, correction or deletion of application data goes to the hiring company. Source: MyGreenhouse FAQ.
- **Reported (Greenhouse):** where employers use **Talent Matching** (AI match score, which does not auto-advance or reject), candidates can **opt out or back in per application**, confirmed with a one-time code. Source: MyGreenhouse FAQ.
- **Reported (Greenhouse):** employers handle erasure requests by deleting the candidate profile (Site Admin) or through privacy integrations (DataGrail, Ethyca, Transcend). Source: https://support.greenhouse.io/hc/en-us/articles/360001636492 (via search summary)
- **Verified (Greenhouse):** MyGreenhouse's cookie notice is "By continuing to use this site, you are agreeing to our use of cookies" with only an "Ok" button (no decline option). Job boards showed no cookie banner. Sources: my.greenhouse.io sign-in page; pawaPay board.

### Inferences
- A candidate-facing "withdraw application" and "download / delete my data" control in one portal would beat both incumbents. That is a concrete Marthire opportunity, and it aligns with NDPA (Nigeria), POPIA (South Africa) and the Kenya DPA.

### Gaps
- Retention defaults for candidate data on Workable (employer-set) were not documented in the sources read.

---

## Screenshot inventory (saved in `screens/`)

Captured on 14 Dec 2026 with Playwright and Chrome, full-page, at 1440 px desktop and 375 px mobile. Some captures timed out on the slow connection; the Kuda job-list desktop capture failed (the mobile one exists).

- candidate-greenhouse-acumen-jobdetail-form-desktop.png
- candidate-greenhouse-acumen-jobdetail-form-mobile.png
- candidate-greenhouse-acumen-joblist-desktop.png
- candidate-greenhouse-acumen-joblist-mobile.png
- candidate-greenhouse-autofill-dialog-desktop.png
- candidate-greenhouse-mygreenhouse-home-desktop.png
- candidate-greenhouse-mygreenhouse-home-mobile.png
- candidate-greenhouse-mygreenhouse-signin-desktop.png
- candidate-greenhouse-mygreenhouse-signin-mobile.png
- candidate-greenhouse-newglobe-joblist-desktop.png
- candidate-greenhouse-newglobe-joblist-mobile.png
- candidate-greenhouse-pawapay-jobdetail-form-desktop.png
- candidate-greenhouse-pawapay-jobdetail-form-mobile.png
- candidate-greenhouse-pawapay-joblist-desktop.png
- candidate-greenhouse-pawapay-joblist-mobile.png
- candidate-workable-heliumhealth-applyform-desktop.png
- candidate-workable-heliumhealth-joblist-desktop.png
- candidate-workable-heliumhealth-joblist-mobile.png
- candidate-workable-jobsworkable-applynow-desktop.png
- candidate-workable-jobsworkable-home-desktop.png
- candidate-workable-jobsworkable-home-mobile.png
- candidate-workable-jobsworkable-jobview-desktop.png
- candidate-workable-jobsworkable-jobview-mobile.png
- candidate-workable-jobsworkable-login-desktop.png
- candidate-workable-jobsworkable-search-desktop.png
- candidate-workable-jobsworkable-search-filters-mobile.png
- candidate-workable-jobsworkable-search-mobile.png
- candidate-workable-kuda-applyform-desktop.png
- candidate-workable-kuda-applyform-mobile.png
- candidate-workable-kuda-import-resume-menu-desktop.png
- candidate-workable-kuda-jobdetail-desktop.png
- candidate-workable-kuda-jobdetail-mobile.png
- candidate-workable-kuda-joblist-mobile.png
