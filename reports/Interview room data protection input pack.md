# Interview room: data-protection input pack (gate G4)

**Purpose.** These are the facts a privacy or legal reviewer needs to assess the interview room under the **Nigeria Data Protection Act 2023 (NDPA)** and, where EU candidates or organizations are involved, the **GDPR**. The source is the implementation specification of 16 December 2026.

**This is not legal advice.** It is an inventory and a list of questions for a qualified reviewer.

## 1. Roles

| Party | Likely role (to be confirmed by the reviewer) |
|---|---|
| Hiring organization (Marthire's customer) | Controller for its recruitment data |
| Marthire | Processor for organizations; controller for its own platform data (accounts, billing, security logs, usage metering) |
| LiveKit (including Deepgram through LiveKit Inference) | Sub-processor: real-time media, speech-to-text, optional recording egress |
| Anthropic | Sub-processor: AI drafting and summaries |
| Hosting provider (cPanel) | Sub-processor: application and database hosting |
| Object storage provider (only if recording is used) | Sub-processor |

## 2. Data inventory

| Data | Subjects | Source | Where stored | Retention | Who can see it |
|---|---|---|---|---|---|
| Live audio and video | Candidate, panelists | Browsers | Not stored. It passes through LiveKit only | Not retained | People in the room |
| Transcript segments | Candidate, panelists | LiveKit agent → Deepgram through Inference → Laravel | Marthire database (encrypted columns) | 90 days; deleted at once on withdrawal | Panelists of that interview, Owners, HR Managers |
| AI outputs (kits, follow-ups, coverage, summaries, evidence) | Candidate (indirectly) | Anthropic, from minimized and redacted input | Marthire database (encrypted) | 90 days; deleted on withdrawal | As for the transcript |
| Recordings (optional, off by default) | Candidate, panelists | LiveKit egress | Private bucket | 90 days; deleted on withdrawal | As for the transcript |
| Chat messages | Participants | Browsers | Marthire database (encrypted) | 90 days | Everyone in the room; then the panel |
| Panelist notes and scorecards | Candidate (opinions about them) | Panelists | Marthire database | Follows the application's retention | Author; then holders of `view_all_evaluations` |
| Consent records | All participants | Lobby and room | Marthire database (append-only) | Kept as evidence of consent; period to be set by the reviewer | Owners, HR Managers, platform admins |
| Participation and audit logs | All participants | Laravel and LiveKit webhooks | Marthire database (immutable) | Period to be set by the reviewer | Owners, HR Managers, platform admins |
| Usage and cost metering | Organization, users (IDs only) | Laravel | Marthire database | Period to be set by the reviewer | Platform admins |

**Never sent to AI:**
- names, emails, phone numbers or application references (redacted or replaced with "Candidate" and "Interviewer n");
- CVs and documents;
- demographic and self-identification data;
- salary and contact details.

## 3. Design choices that support compliance

- **Off by default.** Transcription and recording are off unless the organizer requests them.
- **Consent per participant, per interview.** The notice states what is captured, who sees it, the 90-day retention and the AI use. Consent is versioned and time-stamped.
- **Saying no has no penalty.** A participant can decline and still be interviewed.
- **Strict withdrawal.** When anyone withdraws, transcription stops at once and the session transcript, derived AI output and recording are deleted. Only minimal audit events remain. A legal hold is the only exception.
- **People decide.** The AI produces no scores, rankings or recommendations, and nothing happens automatically.
- **Access.** Only named panelists, plus Owners and HR Managers, can access the room and records. Moderator joins are visible to everyone and audited.
- **Accountability.** Every view and deletion of a transcript or recording is logged.

## 4. Questions for the reviewer

1. **Lawful basis** under NDPA s.25 and GDPR Art. 6:
   - consent for transcription, recording and AI processing, or legitimate interest with consent as an added safeguard?
   - Is consent "freely given" in a hiring setting, given that the candidate may feel pressure? The design lets the candidate decline with no penalty.
2. **DPIA.** Does this processing need a data-protection impact assessment under NDPA s.28 and GDPR Art. 35? AI in recruitment is likely high risk.
3. **Cross-border transfers** (NDPA Part VIII, GDPR Chapter V). LiveKit, Deepgram and Anthropic process data outside Nigeria. In the Phase 0 spike (16 December 2026), LiveKit Cloud routed both the browser and the agent through its **Saudi Arabia (Jeddah)** region; Anthropic and Deepgram are probably in the US. The spike's hosted agent runs in LiveKit's `eu-central` region, but the LiveKit project's **observability region is `us`**: LiveKit warned that agent "recordings, transcripts, and traces" are stored there, outside the EU, and that keeping them in-region needs a new project created with an EU observability region. The reviewer should decide the project's observability region (and whether LiveKit's agent observability should be switched off) before production, since the project region can't be changed afterwards. Which transfer mechanism applies? Should "no EU residency initially" be revisited for EU customers?
4. **Sub-processor terms.**
   - Confirm the DPAs with LiveKit (does it cover Deepgram through Inference?) and Anthropic.
   - Confirm Anthropic's retention terms and zero-data-retention eligibility.
   - Confirm whether LiveKit Inference or Deepgram retain audio or text.
5. **Retention.**
   - Are 90 days for transcripts and recordings appropriate?
   - How long should consent records, audit logs and usage metering be kept?
6. **Automated decision-making** (NDPA s.37, GDPR Art. 22). Does "AI suggests, people decide, no scoring" keep this out of scope? What transparency wording is needed?
7. **EU AI Act** (if selling to the EU). Recruitment AI is high-risk under Annex III. What obligations fall on Marthire as provider and on organizations as deployers?
8. **Notices and terms.** Changes needed to:
   - the privacy policy;
   - the organization terms (controller–processor clauses);
   - the candidate-facing notice in invitations and the lobby.
9. **Data-subject requests.** Does withdrawal deletion together with `AccountDataPurgeService` meet access and erasure duties? What process should a legal hold follow?
10. **Registration.** Do Marthire's processing volumes require registration with the NDPC, or an annual compliance audit, as a data controller or processor of major importance?

## 5. Documents the reviewer will need

- the implementation specification;
- the LiveKit, Deepgram and Anthropic DPAs and sub-processor lists;
- the current privacy policy and organization terms;
- the candidate notice text (a draft is in the lobby screen of the interface mock).
