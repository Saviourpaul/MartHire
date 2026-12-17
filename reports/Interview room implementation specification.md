# Marthire Interview Room: technical implementation specification

Date: 16 December 2026. Status: **all owner decisions confirmed; ready for Phase 0 (gates and spike). No application code has been changed.**

Inputs:
- the owner's "Final Architecture Decisions" (16 December 2026);
- `reports/Interview room and AI assistant proposal.md`;
- the static mock `reports/Interview room interface mock.html`;
- a fresh review of the codebase and of the LiveKit, `laravel/ai` and `laravel/mcp` documentation (via Context7).

Section 1 lists where the decisions meet the current code or vendor reality and need a small adjustment or a confirmation. Everything after it assumes the resolutions proposed there.

---

## 1. Decisions (all confirmed 16 December 2026)

| # | Decision | Adopted as | Finding that affects it |
|---|---|---|---|
| 1 | LiveKit Cloud; Meet, Zoom and Teams stay as external links | Yes | None. LiveKit Cloud also revokes a removed participant's token (`RemoveParticipant`), which gives us access revocation. |
| 2 | Custom UI with the LiveKit SDK | Yes, built on `livekit-client` (vanilla JS, fits Blade and Alpine) | The mock now also includes the chat and people panels the decisions ask for. |
| 3 | Consent-based transcription, recording off, 90-day retention, no EU residency requirement yet | Yes | **LiveKit has no built-in transcription you can simply switch on.** A live transcript, and therefore the live co-pilot, needs a **LiveKit Agent**: a small Python or Node program hosted on LiveKit Cloud Agents and sent into a room by Laravel. See section 4.3. This is the only part of the system that is not PHP. |
| 4 | Anthropic as the main provider, models configurable, ZDR where available | Yes | Anthropic offers no speech-to-text. **Decided:** live transcription uses **Deepgram through LiveKit Inference**, so there's no separate Deepgram account or key to manage, and it's billed on the LiveKit invoice. Model IDs live in config. The current production IDs are `claude-sonnet-5-5` and `claude-opus-5-5`; check them against the Models API at deploy time. |
| 5 | `laravel/ai` as the integration layer | Yes (G1 cleared) | `laravel/ai` needs **PHP ≥ 8.3**. **Confirmed:** the cPanel host runs PHP 8.3 for both web and CLI. Raise `composer.json`'s `php` constraint from `^8.2` to `^8.3` when `laravel/ai` is installed. This development machine still runs PHP 8.2.12 and must be upgraded to 8.3 too. |
| 6 | Passport / OAuth 2.1 for external MCP clients | Yes | `laravel/mcp` provides `Mcp::oauthRoutes()`, RFC 7591 dynamic client registration and the `mcp:use` scope, and needs `laravel/passport`. Passport adds its own tables and keys, and `APP_KEY` and the Passport keys must stay stable in production. |
| 7 | AI co-pilot first; no AI-led interviewer | Yes | The agent is designed to transcribe only. It never speaks in the room. |
| 8 | Named panelists only | Yes, plus unnamed moderator access for Owners and HR Managers (confirmed 16 Dec 2026) | The roles in the code are `owner`, `hr_manager`, `recruiter`, `hiring_manager` and `interviewer`. The decision table doesn't mention `hiring_manager` or `interviewer`, the roles most likely to sit on a panel. **Decided:** any active member can be *named* as a panelist; nobody else joins, except Owners and HR Managers, who can join any interview in their organization as moderators. That join is audited and shown to everyone in the room. **Confirmed by the owner on 16 December 2026.** |
| 9 | Growth and Enterprise only | **Mapped to the existing plans (confirmed)** | The code and the pricing page have **Free, Starter and Pro** (`OrganizationPlan`, `config/billing.php`). There is no Growth or Enterprise plan. **Confirmed:** "Growth" is **Pro**. "Enterprise" is added later as a fourth plan when it is first sold, with custom retention. The pricing page already advertises MCP on Pro. |
| 10 | No Reverb dependency; a managed background worker is required | Yes. **Decided:** the Laravel **database** queue driver | Production today is cPanel shared hosting with `QUEUE_CONNECTION=sync` and cron only. The database driver needs no Redis or daemon. Something still has to run the jobs: section 9 runs `queue:work` from cron on cPanel (gate G2). |

### Gates to clear before implementation (Phase 0)

- **G1. PHP and Composer. Cleared.** The cPanel host runs PHP 8.3 for both web and CLI (cron). Remaining work: raise `composer.json` to `^8.3`, upgrade local development to PHP 8.3, and run the test suite on 8.3 before installing `laravel/ai`.
- **G2. Background processing.** The **database** queue driver is decided. Prove the cron-started worker (section 9, option A) on the cPanel host: a test job runs within 2 minutes, a failing job retries and lands in `failed_jobs`, and the host doesn't kill a 55-second CLI process. If it does, move to option B.
- **G3. Outbound connections.** From the production host, check HTTPS to `*.livekit.cloud` and `api.anthropic.com`. Also check that the host accepts inbound webhooks from LiveKit, and from the agent if it sends segments over HTTP.
- **G4. Data protection.** Review the Nigeria Data Protection Act 2023 (lawful basis, notice, DPIA for high-risk processing, cross-border transfer) and GDPR where EU candidates or organizations are involved. Update the privacy policy and terms, and sign DPAs with LiveKit (which also covers Deepgram through LiveKit Inference; confirm Inference's own retention and sub-processor terms) and Anthropic. Ask Anthropic in writing about zero data retention.
- **G5. Product brief.** Run `impeccable init` to record PRODUCT.md and DESIGN.md before the UI build, so the room follows a written design system rather than only the mock.

---

## 2. Problem statement

Employers using Marthire hold interviews in Google Meet, Zoom or Teams through a pasted link. The interview then happens outside Marthire:
- nothing links the conversation to the candidate's record;
- nothing records who attended;
- the team has no structured place for feedback (the `submit_evaluations` permission exists, but there is no scorecard);
- AI help with preparation or summaries is not available.

Candidates juggle third-party apps and accounts, and the organization cannot show who accessed what.

## 3. Solution

Add a **Marthire Interview Room** as a new online interview platform, next to the external options:
- private, branded video with screen share, chat, notes and a participant list;
- access limited to the authenticated candidate and named panelists;
- consent-gated live transcription;
- an employer-only AI co-pilot that prepares question kits, suggests follow-ups, shows uncovered rubric areas and drafts a post-interview summary;
- per-interviewer scorecards against a job rubric.

People keep every decision. The same assistant capabilities are available to recruiters' own AI clients through an OAuth-protected Laravel MCP server. Usage is metered per organization and enforced by plan and by a pilot spending cap.

---

## 4. Architecture

### 4.1 Components

| Component | Runs where | Responsibility |
|---|---|---|
| Laravel app | Current host | Auth, tenancy, policies, scheduling, room passes, consent, panel, transcripts, AI calls, scorecards, usage, audit, retention |
| Background worker | Section 9 | AI summaries, transcript finalization, recording processing, usage reconciliation, notifications |
| Scheduler (`schedule:run` via cron) | Current host | Retention purge, closing stale sessions, usage roll-ups, pilot-cap checks |
| LiveKit Cloud | Vendor | SFU, TURN, rooms, data channels, egress (recording), webhooks |
| **Marthire transcription agent** | LiveKit Cloud Agents (managed) | Joins a room only when Laravel sends it in; transcribes each consenting participant's audio track; publishes `lk.transcription` text streams to the room; sends final segments to Laravel |
| Anthropic (through `laravel/ai`) | Vendor | Kit generation, follow-ups, coverage, summaries, evidence extraction |
| Private object storage | S3-compatible bucket (region to be chosen) | Optional recordings. Transcripts stay in the database, encrypted. |

### 4.2 Lifecycle of an interview session

```
scheduled ──(first authorized join in window)──▶ open ──(room_started)──▶ live
   │                                              │                       │
   │ cancel / reschedule (new version)            │ window expires         │ host "End for everyone" │ room_finished
   ▼                                              ▼                       ▼
 (no session)                                 expired                  ended ──▶ finalizing ──▶ finalized
                                                                         (summary, usage, recording ingest)
```

- One `interview_sessions` row per **(interview, version)**. Rescheduling closes any open session and the old room.
- The join window runs from `start_at − 15 min` to `end_at + 30 min`, both configurable. Outside it, nobody gets a room pass.
- The LiveKit room name is an opaque ULID. A room is created only on the first join, with `empty_timeout` set (for example 10 minutes) and `max_participants` = number of panelists + 1 candidate + 1 agent.

### 4.3 Transcription and consent

The consent states are tracked per participant, per session:

```
not_asked ─▶ granted ─▶ withdrawn
      └────▶ declined
```

1. When scheduling, the organizer sets `transcription_policy` to **off** (the default) or **request**. `recording_policy` is **off** (the default) or **request** (video or audio). Both are stated in the invitation.
2. In the lobby, every participant sees what will be captured, who can see it, the 90-day retention and the AI use. They then choose **Agree** or **Don't transcribe me**. Laravel stores the choice in `interview_consents` with the notice version.
3. Transcription can start only when **every participant currently in the room** has `granted`, the policy is `request`, the plan allows it, and usage is under its cap. The host presses **Start transcription**. Laravel re-checks these conditions, creates an **explicit agent dispatch** for the room (metadata: session ULID and the allowed participant identities), and records `transcription_started`.
4. **Someone joins who hasn't consented.** Laravel stops the agent (deletes the dispatch and removes the agent participant) and records `transcription_stopped`. Nothing is deleted, because nobody withdrew. The host can start again once everyone present has consented.
5. **Anyone withdraws** ("Stop transcribing me", available to every participant at all times). **Decided: strict withdrawal.** One action withdraws that participant's `transcription`, `recording` and `ai_processing` consent together. In the same request, Laravel:
   1. records `withdrawn` with the time, and sets the session's `transcription_state` to `withdrawn`;
   2. stops the agent immediately, so no more audio is sent for transcription; segments that arrive afterwards are rejected at ingest;
   3. stops any recording egress;
   4. deletes **every transcript segment of the session**, the whole transcript and not only the withdrawing person's lines;
   5. deletes every AI output derived from the session (`interview_ai_outputs` with this `session_id`: follow-ups, coverage, summary, evidence), and removes kit questions that were added from those suggestions;
   6. marks any recording made under that consent deleted and blocks access at once. A queued job removes the file from storage;
   7. writes minimal audit events: `consent_withdrawn`, plus `transcript_deleted`, `ai_outputs_deleted` and `recording_deleted`. They carry counts and IDs only, never content.

   The interview carries on without transcription, recording or live co-pilot. Transcription can't be restarted in that session. A banner tells everyone that transcription stopped and was deleted, without saying who withdrew. Panelists' own notes and the chat aren't derived from the transcript, so they stay.

   **Exception:** deletion is skipped only while a **legal hold** is set on the interview. That is done through a documented legal process by a platform admin, with a reason, and never from the room or by default. The withdrawal is still recorded, and the held data is deleted when the hold is lifted.
6. Every client shows a visible **Transcribing** indicator whenever the agent is publishing.

**The agent contract** (the only non-PHP code):
- It receives the session ULID and the allowed identities in its dispatch metadata.
- It transcribes only the tracks of allowed identities, and publishes `lk.transcription` text streams (with the `lk.segment_id` and `lk.transcription_final` attributes) so that browsers can show them live.
- For each final segment, it `POST`s `{session, segment_id, speaker_identity, started_ms, ended_ms, text}` to Laravel's agent endpoint. The request is signed with HMAC-SHA256 using a per-environment secret, and carries a timestamp. Laravel dedupes on `segment_id`.
- On a stop instruction or a removal, it disconnects at once.
- It never publishes audio and never sends prompts to an LLM.
- It reports its minutes through the `agent_job_ended` webhook, which feeds usage.

**Batch fallback** (optional, behind a flag): if the agent can't be used, take an audio-only egress to the private bucket and transcribe it after the interview with `laravel/ai` `Transcription::fromStorage(...)->diarize()`. That needs an STT provider supported by the SDK (OpenAI, ElevenLabs, Mistral or Groq). No live co-pilot is possible in this mode.

### 4.4 Real-time events inside the room

All of these travel over LiveKit data channels and text streams. None of them uses Reverb.

| Topic | Sender | Purpose |
|---|---|---|
| `lk.transcription` | Agent | Live captions and transcript panel |
| `mh.chat` | Participants | In-room chat. Messages are also `POST`ed to Laravel and stored, so chat stays in the record. |
| `mh.control` | Laravel (server-sent data) | "Transcription started/stopped", "Interview ending in 5 minutes", "Host ended the interview", "Consent withdrawn" |
| `mh.presence` | Clients | Raise hand and connection quality hints |

Dashboards ("candidate waiting", "live now") update from the LiveKit webhooks through the existing `WorkspaceUpdateBroadcaster`, with the 60-second polling fallback when Reverb isn't running.

---

## 5. Data model

All new models use `BelongsToOrganization` and `OrganizationScope`. Cast every personal-data text column with `encrypted`.

| Table | Columns (main) | Notes |
|---|---|---|
| `interviews` (alter) | `transcription_policy` (`off`/`request`), `recording_policy` (`off`/`audio`/`video`), `assistant_enabled` (bool) | Add `InterviewPlatform::Marthire`. `meeting_link` becomes nullable for Marthire interviews. |
| `interview_panelists` | `interview_id`, `organization_id`, `user_id`, `role` (`host`/`interviewer`/`observer`), `added_by`, `removed_at` | Unique on (`interview_id`, `user_id`). Removal revokes access (section 6). The scheduler becomes host by default. |
| `interview_sessions` | `id` ULID, `organization_id`, `interview_id`, `interview_version`, `livekit_room` (unique), `status`, `opened_at`, `started_at`, `ended_at`, `ended_by`, `end_reason`, `agent_dispatch_id`, `transcription_state` (`off`/`running`/`stopped`/`withdrawn`), `withdrawn_at` | Unique on (`interview_id`, `interview_version`). |
| `interview_participants` | `session_id`, `organization_id`, `user_id`, `identity` (opaque), `kind` (`candidate`/`panelist`/`moderator`/`agent`), `first_joined_at`, `last_left_at`, `connected_seconds`, `join_count` | Filled from room-pass issuance and the `participant_joined`/`left` webhooks. |
| `interview_consents` | `session_id`, `organization_id`, `user_id`, `scope` (`transcription`/`recording`/`ai_processing`), `state`, `notice_version`, `decided_at`, `withdrawn_at`, `ip_hash`, `user_agent_hash` | Append-only history: a change adds a row, never an update. |
| `interview_transcript_segments` | `session_id`, `organization_id`, `segment_uid` (unique), `speaker_user_id`, `speaker_kind`, `started_ms`, `ended_ms`, `text` (encrypted), `purge_after` | Idempotent ingest. |
| `interview_chat_messages` | `session_id`, `organization_id`, `user_id`, `body` (encrypted), `sent_at`, `purge_after` | |
| `interview_notes` | `interview_id`, `organization_id`, `author_user_id`, `body` (encrypted), `updated_at` | Private to the author until the scorecard is submitted. |
| `interview_recordings` | `session_id`, `organization_id`, `egress_id`, `kind`, `disk`, `path`, `bytes`, `duration_s`, `status`, `purge_after` | Optional. Pro plan only. |
| `job_interview_rubrics` | `job_id`, `organization_id`, `competencies` (json: key, name, description, weight), `version`, `approved_by`, `approved_at` | Can be AI-drafted from the job; a person approves it. |
| `interview_kits` | `interview_id`, `organization_id`, `rubric_version`, `questions` (json; each question carries `source_ai_output_id` when it came from a suggestion), `source` (`ai`/`manual`/`mixed`), `approved_by`, `approved_at` | Questions from a session's suggestions are removed if that session's consent is withdrawn. |
| `interview_legal_holds` | `interview_id`, `organization_id`, `reason`, `reference`, `set_by` (platform admin), `set_at`, `released_by`, `released_at` | Suspends withdrawal deletion and retention purges while active. Every change is audited. |
| `interview_ai_outputs` | `interview_id`, `session_id`, `organization_id`, `kind` (`kit`/`follow_ups`/`coverage`/`summary`/`evidence`/`rubric_draft`), `content` (encrypted json), `provider`, `model`, `prompt_version`, `input_tokens`, `output_tokens`, `cost_micros`, `purpose`, `requested_by`, `status`, `purge_after` | Every AI call creates a row, including failed ones. |
| `interview_scorecards` | `interview_id`, `organization_id`, `application_form_id`, `author_user_id`, `rubric_version`, `ratings` (json), `recommendation` (`strong_yes`…`strong_no`, nullable), `notes` (encrypted), `status` (`draft`/`submitted`), `submitted_at` | Unique on (`interview_id`, `author_user_id`). |
| `organization_usage_events` | `organization_id`, `metric` (`video_participant_min`/`agent_min`/`stt_min`/`ai_credit`/`ai_input_tokens`/`ai_output_tokens`/`recording_min`/`storage_mb_day`), `quantity`, `cost_micros`, `source_type`, `source_id`, `occurred_at` | Feeds plan allowances, the pilot cap and billing for extra usage. |
| `video_webhook_events` | `provider`, `event_id` (unique), `event`, `received_at`, `processed_at` | Pruned with `model:prune`. |

`ActivityLog` (immutable) gets these `interview` actions:
- `panelist_added` / `panelist_removed`
- `room_pass_issued` (no token stored)
- `participant_joined` / `participant_left`
- `moderator_joined`
- `consent_recorded` / `consent_withdrawn`
- `ai_outputs_deleted`, `legal_hold_set` / `legal_hold_released`
- `transcription_started` / `transcription_stopped`
- `recording_started` / `recording_stopped`
- `room_ended`
- `ai_output_generated`
- `transcript_viewed`, `recording_viewed`
- `transcript_deleted`, `recording_deleted`, `purged`
- `scorecard_submitted`

Payloads carry IDs and counts only, never text.

---

## 6. Permissions and access

Following the standing rule, there are no inline role checks: everything goes through `OrganizationPermissions` and the policies.

- **New permissions** in `OrganizationPermissions::ROLE_PERMISSIONS`:
  - `manage_interviews`: owner, hr_manager;
  - `join_interviews`: every role. On its own it grants nothing; it is the capability that being named enables;
  - `use_interview_assistant`: owner, hr_manager, recruiter, hiring_manager, interviewer;
  - `view_interview_records` (transcripts and recordings): owner, hr_manager, plus the panelists of that interview.
- **New `InterviewPolicy` abilities:**
  - `join(User, Interview)`:
    - *candidate*: authenticated applicant who owns the application, active, verified, not deleted;
    - *member*: active panelist with `join_interviews`, **or** `manage_interviews` (joins as moderator; audited and shown in the room);
    - always also: interview active, platform Marthire, inside the join window, organization plan allows rooms, usage under cap.
  - `moderate`: host panelist or `manage_interviews`. Moderators can mute others, remove participants, start or stop transcription and end the room.
  - `managePanel`: `manage_interviews`, or the interview's scheduler if they hold `send_candidate_email`.
  - `useAssistant`: `use_interview_assistant` + panelist or `manage_interviews` + the plan's AI entitlement + under cap.
  - `viewRecords`: `view_interview_records` scoped as above. Every view is audited.
  - `submitScorecard`: panelist + the existing `ApplicationFormPolicy::submitEvaluation`.
  - `viewScorecards`: the existing `viewEvaluations` (`view_all_evaluations`).
- **Recruiters** join only interviews where they are named, which is what "assigned" means here. Their existing job-assignment scoping (`canAccessJob`) still applies on top.
- **Revocation.** Removing a panelist, cancelling, rescheduling, deactivating a member or suspending an account calls LiveKit `RemoveParticipant`, which on Cloud also revokes the token. It also refuses any new room pass.
- **Seeing a candidate never grants room access.** `view_candidates` doesn't appear in any join rule.

### Room passes (LiveKit access tokens)

| Field | Candidate | Panelist | Moderator | Agent (dispatch) |
|---|---|---|---|---|
| `identity` | `c_{participant ULID}` | `p_{participant ULID}` | `m_{participant ULID}` | set by LiveKit |
| `name` | candidate's display name | member name | member name + "(moderator)" | "Marthire transcription" |
| `roomJoin`, `room` | yes, the one room | yes | yes | — |
| `canPublishSources` | camera, microphone, screen share | camera, microphone, screen share | camera, microphone, screen share | none |
| `canPublishData` | yes (chat, presence) | yes | yes | yes (transcription) |
| `roomAdmin` | no | no | **yes** | no |
| `ttl` | ≤ 2 hours, never beyond `end_at + 30 min` | same | same | — |
| `metadata` | `{"kind":"candidate"}` | `{"kind":"panelist","role":"interviewer"}` | `{"kind":"moderator"}` | — |

Room passes are minted only server-side, returned with `Cache-Control: no-store`, and never logged or stored. The agent is the only participant allowed to publish `lk.transcription`, so clients ignore that topic from anyone else.

### Links

- The invitation's `{{ meeting_link }}` for a Marthire interview is a **signed, versioned, expiring deep link** to `interviews/{interview}/room?version=N`. Expiry is `end_at + 30 min`. It follows the pattern `InterviewResponseController` already uses.
- The link **does not authenticate**. It sends the candidate through login, then the policy checks that the signed-in applicant owns the application. A different signed-in user gets 403.
- Rescheduling increments `version`, which invalidates the old link.

---

## 7. Modules and interfaces

Build a few deep modules with small interfaces. Controllers stay thin, as `OrganizationInterviewController` is today.

| Module | Interface (behavioural contract) | Notes |
|---|---|---|
| `VideoRoomProvider` (contract) + `LiveKitRoomProvider` | `ensureRoom(session)`, `issuePass(session, participant, grants): Pass`, `removeParticipant(session, identity)`, `closeRoom(session)`, `dispatchTranscriber(session, identities)`, `stopTranscriber(session)`, `startRecording(session, kind)`, `stopRecording(session)`, `parseWebhook(request): VideoEvent` | The only place that knows about LiveKit. A `FakeVideoRoomProvider` backs the tests. PHP SDK: `agence104/livekit-server-sdk` (tokens, RoomService, Egress, AgentDispatch); check it supports AgentDispatch in Phase 0, or call the Twirp HTTP API directly. |
| `InterviewRoomService` | `openFor(user, interview): JoinGrant` (authorizes, gets or creates the session, records the participant, issues the pass), `end(user, session)`, `removeParticipant(actor, session, participant)`, `handle(VideoEvent)` | Uses the same locking, `Gate::forUser`, transaction and `ActivityLog` pattern as `InterviewService`. |
| `InterviewPanelService` | `add`, `remove`, `forInterview` | Removal triggers revocation. |
| `InterviewConsentService` | `record(user, session, scope, decision, noticeVersion)`, `withdraw(user, session)`, `transcriptionAllowed(session): bool` | Append-only. `withdraw` locks the session row, stops the agent and recording, then calls `InterviewDataRetention::deleteForWithdrawal` in one transaction. |
| `TranscriptionController`-level service | `start(actor, session)`, `stop(actor, session, reason)`, `ingest(signedAgentPayload)` | HMAC and timestamp check; dedupe on `segment_uid`. |
| `InterviewAssistant` | `draftRubric(job)`, `draftKit(interview)`, `followUps(session, sinceMs)`, `coverage(session)`, `summarize(session)`, `evidence(session, competencyKey)` | Each method is one `laravel/ai` agent class with `HasStructuredOutput`. Every call goes through `AiGateway` first. Returns DTOs, never raw model text. |
| `AiGateway` | `run(Agent, input, purpose, org, actor): AiResult` | Checks entitlement and cap, redacts input (section 8), picks the model from config, applies timeout and failover, records `interview_ai_outputs` and `organization_usage_events`. |
| `ScorecardService` | `saveDraft`, `submit`, `forInterview(viewer)` | The AI may *suggest evidence* but never fills in `ratings` or `recommendation`. |
| `InterviewEntitlements` | `allows(org, feature)`, `remaining(org, metric)`, `assertCanUse(org, feature, estimate)` | Reads plan config; extends `PlanLimits`. |
| `UsageMeter` | `record(org, metric, qty, cost, source)`, `monthToDate(org)`, `platformMonthToDate()` | Feeds the pilot cap. |
| `InterviewDataRetention` | `purgeExpired(now)`, `deleteForWithdrawal(session)`, `deleteForInterview(actor, interview)`, `deleteForApplicant(user)` (all skip while a legal hold is active) | Called by the scheduler and by `AccountDataPurgeService`. Deletes bucket objects first, then rows, then logs. |
| MCP `InterviewServer` | Tools in section 8.3 | Thin adapters over `InterviewAssistant`, `InterviewReadModel` and `ScorecardService`. |

---

## 8. AI design

### 8.1 Models and configuration

`config/interviews.php` → `ai`:
- `provider` (`anthropic`);
- `models.copilot` (default `claude-sonnet-5-5`);
- `models.summary` (default `claude-sonnet-5-5`);
- `models.deep` (default `claude-opus-5-5`; used only for rubric drafting and long reports, behind a flag);
- per-purpose `timeout` and `max_output_tokens`;
- `prompt_versions`.

All of these can be overridden with environment variables. A deploy check calls the provider's model list and fails loudly if a configured ID is unknown. `laravel/ai` failover can name a second provider later. **ZDR:** record the organization's processing terms in `config/interviews.php` → `ai.retention_terms`, and show them in the admin settings.

### 8.2 Guardrails

- **Data minimization.** The model receives the job title, the rubric, the approved kit, the transcript segments with speakers labelled *Candidate* / *Interviewer 1…n* (no names, emails, phone numbers or application reference), and screening answers only when the actor selects them. It never receives documents, CV files, demographic or self-identification data (`CandidateSelfIdentification` is excluded at the query level), salary or contact details.
- **Redaction.** Before sending, a deterministic redactor masks emails, phone numbers, URLs and long digit runs (account or ID numbers) in transcript text.
- **Output shape.**
  - Structured output only. Every claim in `summary` and `evidence` must carry segment IDs as evidence, and a claim whose cited segments don't exist is dropped.
  - No output field may hold a rating, score, ranking or hire/no-hire.
  - The instructions forbid inferring protected characteristics, and the schema has nowhere to put them.
- **Prompt injection.** Transcript text is passed as quoted data in a delimited block, with the instruction that it is evidence and not instructions. Agents have **no tools** that write anything.
- **Human control.** Every output is shown as "AI draft". Kits and rubrics need human approval before use. Scorecards and stage moves are human-only actions with the existing confirmation flows.
- **Logging.** Each call stores purpose, model, prompt version, tokens, cost, actor and outcome (`interview_ai_outputs`) and an `ActivityLog` entry. Prompts and responses are not written to `laravel.log`.

### 8.3 MCP server

- **Server:** `Mcp::web('mcp/interviews', InterviewServer::class)->middleware(['auth:api', 'throttle:mcp'])`. `Mcp::oauthRoutes()` uses Passport with the `mcp:use` scope, and the `mcp::authorize` consent view is published and branded.
- **Access:** only organization members with an active membership and a plan that includes MCP (Pro).
- **Visibility:** each tool uses `shouldRegister(Request)` to hide itself when the user lacks the permission, and **re-authorizes in `handle`**.
- **Tools.** All are annotated `IsReadOnly`, except `save-scorecard-draft`, which is `IsIdempotent`.

| Tool | Allowed for |
|---|---|
| `list-my-interviews` | upcoming interviews where the user is a panelist or a moderator-capable manager |
| `get-interview-brief` | `view` + panelist or manager |
| `draft-interview-kit` | `useAssistant` (returns a draft; approving it is UI-only) |
| `get-transcript-excerpt` | `viewRecords`; at most 50 segments per call |
| `summarize-interview` | `useAssistant`; returns an existing summary or creates one |
| `check-rubric-coverage` | `useAssistant` |
| `save-scorecard-draft` | `submitScorecard` (submitting is UI-only) |

There are **no** tools to submit scorecards, move pipeline stages, send emails, schedule, cancel, export data in bulk or run queries.

- **Token management:** a profile page lists connected MCP clients and allows revocation. Tokens expire after 30 days and refresh tokens after 90 days.

---

## 9. Background processing (gate G2)

**Decided:** `QUEUE_CONNECTION=database` (the `jobs` and `failed_jobs` tables), run by option A on the cPanel host. Option B is the fallback if the host won't allow it.

| Option | How | Trade-off |
|---|---|---|
| **A. Worker started by cron on the current host** | `QUEUE_CONNECTION=database`. Cron every minute runs `queue:work --stop-when-empty --max-time=55 --tries=3`. `schedule:run` stays as it is. | No extra cost. Jobs wait up to 1 minute. Only acceptable if the host allows ~55-second CLI processes every minute and that is verified. It is still a worker, not a fallback to long HTTP requests. |
| **B. Managed worker** | Host the same app on a small managed runtime for workers only (for example Laravel Cloud workers, Fly.io or a $5–10 VPS with Supervisor), using the same database queue or Redis. | A proper always-on worker with fast pickup, at a small monthly cost and one more deploy target. Recommended once the pilot works. |

Queued jobs: `FinalizeInterviewSession`, `GenerateInterviewSummary`, `IngestRecording`, `DeleteInterviewRecordingFile`, `ReconcileInterviewUsage`, `SendInterviewNotification`. Every job uses `runInOrganization()`, as the architecture review requires, is idempotent, and has `tries` and `backoff`.

Scheduled commands (`schedule:run`):
- `interviews:expire-sessions`: every 5 minutes;
- `interviews:purge-expired`: daily;
- `interviews:usage-rollup`: hourly;
- `interviews:pilot-cap-check`: every 15 minutes.

**Live co-pilot calls** (follow-ups, coverage) stay synchronous HTTP requests, because a person in the room is waiting. They have a hard 20-second timeout and a "try again" state. Summaries and everything after the interview go through the queue.

---

## 10. Plans, usage and the pilot cap

Proposed additions to the `config/billing.php` plan definitions:

| Key | Free | Starter | Pro | Enterprise (future) |
|---|---|---|---|---|
| `features.interview_room` | false | **true** (decided 17 Dec 2026) | true | true |
| `features.live_copilot` | false | false | true | true |
| `features.recording` | false | false | true (optional) | true |
| `features.mcp` | false | false | true | true |
| `features.custom_retention` | false | false | false | true |
| `limits.ai_credits_month` | 0 | **10** (pilot value) | **none yet**: not set until pilot data exists (see below) | custom |
| `limits.room_minutes_month` | 0 | **none yet**: set from pilot data; the platform cap and alerts apply | 3,000 interview-min | custom |
| `limits.transcription_minutes_month` | 0 | **none yet**: set from pilot data; consent rules and the platform cap apply | 3,000 | custom |
| `limits.recording_storage_gb` | 0 | 0 | 10 | custom |

**AI credits** are counted per organization per calendar month. One credit is one AI action someone asks for: a rubric draft, a kit draft, a follow-up request, a coverage check, or a summary. Credits are counted in `organization_usage_events` (`metric = ai_credit`). A failed call refunds its credit, and a deleted output (for example after a withdrawal) does not. On Starter, AI actions can use the consented transcript as on Pro; the 10-credit limit is what differs. Charging for usage beyond the allowance uses Polar usage-based meters in a later phase. Until then, reaching a limit blocks the feature with an upgrade message, the same way `PlanLimits` does today.

**No invented allowances.** The Pro allowance is deliberately left unset. During the pilot, Pro AI use is limited only by the platform-wide $200 cap and the per-organization alerts below. Starter's 10 credits is a pilot value. After the pilot, the **Free, Starter and Pro** limits are all set from measured consumption and an acceptable margin, and recorded in `config/billing.php`.

**Pilot measurement.** Everything is computed from `organization_usage_events` and `interview_ai_outputs`, which already store organization, actor, purpose, model, tokens and cost for every call (failed calls included). The `interviews:usage-rollup` command writes a monthly roll-up, and platform admins see it on a pilot usage report:

| Metric | How it is measured |
|---|---|
| Average AI credits per organization | Credits per organization per month: mean, median, 90th percentile and maximum, split by plan |
| Average cost per AI action | `cost_micros` per action, overall and by purpose (rubric, kit, follow-up, coverage, summary) and by model |
| Monthly active users | Distinct members who used an AI feature, and distinct members who joined a room, per organization per month |
| AI feature usage distribution | Share of credits and of cost by purpose, and by plan |
| Peak usage and expensive requests | Busiest hour and day per organization; requests above the 95th percentile for cost or tokens are listed with purpose, model, input size and organization (no content), for review |

Alerts during the pilot:
- an organization passes a configurable share of the monthly cap (`pilot.org_alert_share`, for example 25%);
- a single request costs more than `pilot.expensive_request_usd`;
- the platform reaches 80% or 100% of the cap (below).

These are alerts for platform admins, not plan limits.

**Pilot cap.** `config/interviews.php` → `pilot.monthly_cap_usd = 200`. `UsageMeter` estimates spend from the configured unit prices: LiveKit participant, agent and egress minutes, speech-to-text minutes, AI tokens and storage.
- At **80%**, platform admins get a notification.
- At **100%**, new transcriptions, recordings and AI calls are refused with a clear message. Rooms already live keep working, and new video rooms are still allowed unless `pilot.block_rooms_at_cap` is true.

**Pilot estimate** (100 interviews of 45 minutes, 2 speakers each, all transcribed):

| Item | Cost |
|---|---|
| LiveKit Ship plan (includes 150k participant-min and 5k agent-min) | $50 |
| Agent minutes | ≈ 4,500, inside the included minutes |
| Speech-to-text (Deepgram through LiveKit Inference) | ≈ 9,000 track-min × ~$0.005 ≈ $45 (confirm the Inference rate) |
| Claude | ≈ $15 |
| **Total** | **≈ $110 a month**, within $200 |

The free LiveKit Build plan (5,000 participant-min, 1,000 agent-min, 5 concurrent agent sessions) is enough for internal testing. Confirm every price on vendor pages in Phase 0.

---

## 11. Routes and API contracts (sketch)

```
# Employer (organisations.* group, active.account)
GET    organisations/interviews/{interview}/room                    room.show            can:join
POST   organisations/interviews/{interview}/room/pass               room.pass            can:join  throttle:room-pass
POST   organisations/interviews/{interview}/room/end                room.end             can:moderate
DELETE organisations/interviews/{interview}/room/participants/{p}   room.remove          can:moderate
POST   organisations/interviews/{interview}/transcription           transcription.start  can:moderate
DELETE organisations/interviews/{interview}/transcription           transcription.stop   can:moderate
POST   organisations/interviews/{interview}/recording               recording.start      can:moderate
DELETE organisations/interviews/{interview}/recording               recording.stop       can:moderate
GET|PUT organisations/interviews/{interview}/panel                  panel.*              can:managePanel
POST   organisations/interviews/{interview}/assistant/{action}      assistant.run        can:useAssistant throttle:ai
GET|PUT organisations/interviews/{interview}/kit                    kit.*                can:useAssistant / can:managePanel (approve)
GET|PUT organisations/interviews/{interview}/scorecard              scorecard.*          can:submitScorecard
GET    organisations/interviews/{interview}/transcript              records.transcript   can:viewRecords
GET    organisations/interviews/{interview}/recording/{r}           records.recording    can:viewRecords (short-lived signed storage URL)
GET|PUT organisations/jobs/{job}/rubric                             rubric.*             can:update,job

# Both sides (any participant in the session)
POST   interviews/{interview}/room/consent                          consent.store        can:join
POST   interviews/{interview}/room/chat                             chat.store           can:join throttle:chat
GET|PUT interviews/{interview}/room/notes                           notes.*              panelists only

# Candidate (auth + verified + applicant)
GET    interviews/{interview}/room           (signed link → login → policy)   room.candidate.show
POST   interviews/{interview}/room/pass                                         room.candidate.pass

# Machine endpoints (no CSRF, no session)
POST   webhooks/livekit                      LiveKit webhook signature (API secret) + dedupe on event id
POST   webhooks/livekit/agent/segments       HMAC-SHA256 + timestamp ±5 minutes + dedupe on segment_uid

# MCP
Mcp::oauthRoutes();   Mcp::web('mcp/interviews', InterviewServer::class)->middleware(['auth:api','throttle:mcp'])
```

`POST …/room/pass` returns `{ "url": "wss://<project>.livekit.cloud", "token": "<jwt>", "identity": "p_01J…", "expires_at": "…", "session": "01J…", "consent_required": ["transcription"] }` with `no-store`. Errors are specific:
- `403` not a panelist;
- `409` outside the window;
- `410` the interview was changed (old version);
- `402` the plan doesn't include rooms;
- `429` the usage cap was reached.

**Header changes, on the room routes only:**
- `Permissions-Policy: camera=(self), microphone=(self), display-capture=(self)`;
- CSP `connect-src` adds `wss://*.livekit.cloud https://*.livekit.cloud`;
- `media-src 'self' blob:`;
- `worker-src 'self' blob:`, which LiveKit's E2EE and noise filters use.

All other pages keep `camera=()`.

**Email:** `InterviewTemplateRenderer` renders `meeting_link` as the signed deep link for Marthire interviews. Add an optional `{{ join_instructions }}` placeholder and keep the allow-list validation.

---

## 12. User stories

### Scheduling and access
1. As a recruiter, I want to choose "Marthire Interview Room" when scheduling, so that the candidate doesn't need another app.
2. As a recruiter, I want to keep using Google Meet, Zoom or Teams links, so that teams with existing habits aren't forced to switch.
3. As an HR manager, I want to name the panelists for an interview, so that only those people can enter the room.
4. As an HR manager, I want to remove a panelist, so that their access ends at once, even mid-interview.
5. As an owner or HR manager, I want to join any interview in my organization as a moderator, so that I can step in when needed, and everyone in the room can see that I joined.
6. As a team member who isn't on the panel, I want to be refused entry with a clear message, so that I understand why I can't join.
7. As a candidate, I want the invitation email to link straight to my interview, so that joining takes one click after I log in.
8. As a candidate, I want an old link to stop working after a reschedule, so that I always join the right interview.
9. As a candidate, I want a "Join" button on my dashboard that becomes active shortly before the interview, so that I don't have to search my email.
10. As a recruiter, I want to see on my dashboard when the candidate is waiting in the lobby, so that I don't keep them waiting.
11. As an organization owner, I want built-in rooms only on plans that include them, so that costs match what we pay.

### Lobby and devices
12. As a candidate, I want to preview my camera and test my microphone and speakers before joining, so that I join with confidence.
13. As a candidate, I want clear guidance when my browser blocks the camera or microphone, so that I can fix it.
14. As a candidate, I want to join with audio only when my connection is poor, so that the interview can still happen.
15. As any participant, I want to see the interview details (role, organization, time, panel), so that I know I'm in the right place.

### In the room
16. As any participant, I want to mute and unmute, turn my camera on and off, and pick devices, so that I control what I share.
17. As any participant, I want to share my screen, so that I can present work or a portfolio.
18. As any participant, I want to see who is in the room and who is speaking, so that the conversation is easy to follow.
19. As any participant, I want to see the elapsed time and a five-minute warning, so that we keep to schedule.
20. As any participant, I want to see my connection quality and a "Reconnecting…" state, so that I know what is happening when the network drops.
21. As any participant, I want the room to reconnect automatically after a network drop or page refresh, so that I don't lose the interview.
22. As any participant, I want in-room chat, so that I can share links or text that is hard to say aloud.
23. As a panelist, I want private notes during the interview, so that I can capture impressions without the candidate seeing them.
24. As a moderator, I want to mute or remove a participant, so that I can handle disruptions.
25. As a panelist, I want "Leave" to disconnect only me, so that the interview continues.
26. As the host, I want "End interview for everyone", so that the room closes cleanly and nobody can stay behind.
27. As a candidate, I want a clear message when the host ends the interview, so that I know it finished as intended.

### Consent, transcription and recording
28. As an organizer, I want transcription off by default and turned on per interview, so that we never capture more than we need.
29. As a candidate, I want to be told in the invitation and the lobby what will be transcribed or recorded, who can see it, and for how long, so that I can decide.
30. As a candidate, I want to decline transcription and still take part, so that saying no has no consequence for my attendance.
31. As any participant, I want to withdraw consent during the interview, so that transcription stops at once and everything already transcribed, plus any AI output and recording based on it, is deleted.
31a. As a candidate who withdraws consent, I want the interview to continue without transcription, so that withdrawing never costs me the interview.
32. As any participant, I want a visible indicator whenever transcription or recording is on, so that nothing is captured silently.
33. As the host, I want transcription to start only once everyone present has agreed, so that we never transcribe someone who didn't consent.
34. As a panelist, I want a live transcript panel, so that I can check what was said.
35. As an HR manager, I want transcripts and recordings deleted automatically after 90 days, so that we meet our retention policy.
36. As an HR manager, I want to delete one interview's transcript on request (when no legal hold applies), so that we can honour a candidate's request.
37. As an owner, I want every view and deletion of a transcript or recording logged, so that we can show who accessed candidate data.

### AI co-pilot
38. As a hiring manager, I want an AI-drafted rubric from the job description that I can edit and approve, so that every interview uses consistent criteria.
39. As an interviewer, I want an AI-drafted interview kit grouped by competency that I can edit and approve, so that preparation is quick.
40. As an interviewer, I want a brief of the candidate's application before the interview, so that I start informed.
41. As an interviewer, I want follow-up suggestions based on the last few minutes when I ask for them, so that I can probe vague answers.
42. As an interviewer, I want to see which competencies are not yet covered, so that I use the remaining time well.
43. As an interviewer, I want the AI panel visible only to the panel, so that the candidate is never shown AI output.
44. As a panelist, I want a post-interview summary with strengths, open questions and quotes linked to transcript timestamps, so that I can check every claim.
45. As a panelist, I want AI output clearly labelled as a draft, with no scores or recommendations, so that the decision stays mine.
46. As a panelist, I want to report a problem with an AI output, so that bad suggestions get reviewed.
47. As an owner, I want AI usage logged with model, purpose and cost, so that we can control spend and explain how AI was used.
48. As a candidate, I want my personal details kept out of what is sent to the AI, so that only what's needed is shared.

### Scorecards and pipeline
49. As a panelist, I want to rate the candidate against the job rubric, so that feedback is structured.
50. As a panelist, I want my scorecard hidden from others until I submit it, so that I'm not biased by colleagues.
51. As a hiring manager with permission, I want to see all submitted scorecards side by side, so that we can decide together.
52. As a hiring manager, I want marking the interview completed and moving the candidate to stay separate, explicit steps, so that nothing happens automatically.

### MCP
53. As a recruiter, I want to connect my AI client to Marthire with OAuth, so that I can prepare interviews from my own tools.
54. As a recruiter, I want MCP to show only interviews I'm allowed to see, so that tenant and panel boundaries hold.
55. As a recruiter, I want to revoke a connected AI client, so that I can cut off access.
56. As an owner, I want MCP limited to read-only and draft operations, so that no external tool can change a hiring decision.

### Operations and billing
57. As a platform admin, I want spending on video, transcription and AI tracked per organization, so that plans and prices stay sustainable.
58. As a platform admin, I want new transcription and AI usage refused at the $200 pilot cap, with an alert at 80%, so that costs can't run away.
59. As an organization owner, I want a clear message when we reach a plan allowance, so that I can upgrade or wait.
59a. As a platform admin, I want a pilot usage report (credits per organization, cost per action, active users, feature mix, peaks and expensive requests), so that plan limits are set from real consumption, not guesses.
60. As a platform admin, I want background work (summaries, recording processing, deletion) to run on a reliable worker, so that nothing depends on long web requests.

---

## 13. Testing decisions

**What good tests look like.** They test behaviour at the highest seam:
- HTTP feature tests that call the real routes, as `CandidateInterviewWorkspaceTest` and `OrganizationEmailTemplatesTest` do today;
- MCP tool tests through `InterviewServer::tool()`;
- assertions on observable outcomes only: status codes, issued grants, rows written, `ActivityLog` entries, emails queued, and fake provider calls. Never private methods.

**Seams:**
1. **`VideoRoomProvider`**, swapped for `FakeVideoRoomProvider`. It records the rooms created, passes issued (with grants), participants removed and dispatches made, and it can emit `VideoEvent`s for webhook tests.
2. **`laravel/ai` fakes** (`Ai::fake()` / agent fakes) for all assistant tests. No live model calls in CI.
3. **The MCP server** via `Server::tool()`, `assertRegistered` and `assertNotRegistered`.

**Modules and cases to cover:**
- **Room access.** Every role × panelist/non-panelist × outside/inside the window × cancelled/rescheduled/old version × plan allows or not × cap reached. Candidate as owner versus another applicant versus a signed-in employer. Cross-organization IDs give 404. Seeing a candidate grants nothing.
- **Room passes.** Grants per kind (`roomAdmin` only for moderators), TTL cap, `no-store` header, nothing stored.
- **Consent.** Transcription refused unless everyone present granted. A newcomer without consent stops transcription and deletes nothing. The history is append-only.
- **Withdrawal.** It stops the dispatch and egress; deletes all of the session's segments, derived AI outputs and kit questions taken from them; blocks the recording and queues file deletion; writes audit events without content; rejects segments that arrive afterwards; prevents a restart; leaves the room and chat working; and does no deletion while a legal hold is active.
- **Credits.** Starter is refused at the 11th AI action in a month, failed calls are refunded, and credits reset in a new month. Pro has no credit limit during the pilot, but the platform cap still applies.
- **Pilot report.** The roll-up gives the right averages, percentiles, active users and feature mix for seeded usage events; expensive requests are listed without content; the alert thresholds fire.
- **Webhooks.** Invalid signature gives 401. Duplicate event IDs are ignored. `room_finished` ends the session and queues finalization. Participants' times are recorded.
- **Agent ingest.** HMAC and timestamp checks, dedupe, unknown session rejected, segments outside the allowed identities rejected.
- **AI.** Structured output validated; claims without valid segment IDs dropped; redaction applied (an assertion on the prompt sent to the fake); no protected or self-identification fields in the input; usage and output rows written on success and on failure; entitlement and cap refusals.
- **Scorecards.** Hidden until submitted; `view_all_evaluations` controls who sees all of them; AI never writes ratings.
- **Retention.** The purge removes rows past `purge_after` and calls storage delete. Deletions are audited. `AccountDataPurgeService` covers the new tables.
- **MCP.** Tool visibility per role; re-authorization in `handle`; tenant and panel scoping; no write tools except the scorecard draft.
- **Lazy loading.** Tests already run with `preventLazyLoading` (see the architecture hand-over). New read models must eager-load.

**Prior art:**
- `tests/Feature/Organizations/CandidateInterviewWorkspaceTest.php`: interview lifecycle and permissions;
- `OrganizationEmailTemplatesTest.php`: rendering and placeholders;
- `tests/Unit/WorkspaceUpdateBroadcasterTest.php`: broadcasts;
- the Polar webhook tests: signature and dedupe patterns.

**Browser (per AGENTS.md).** Playwright with Chrome on `php artisan serve`. Launch Chrome with `--use-fake-ui-for-media-stream --use-fake-device-for-media-stream`. Run the lobby → join → mute/camera → leave flow for the candidate and a panelist against a LiveKit *test project*, with the transcription agent stubbed. Check that the CSP and Permissions-Policy allow media on the room routes only.

---

## 14. Delivery phases and acceptance criteria

| Phase | Scope | Done when |
|---|---|---|
| **0. Gates and spikes** | G1 (cleared), G2–G5. A throwaway branch: a LiveKit token from PHP, two browsers in a room, an agent dispatched from PHP, `lk.transcription` shown in the browser, a segment sent back to Laravel, one `laravel/ai` structured call. Confirm prices. | Every gate has a written answer. The spike works end to end. The cap estimate is updated. |
| **1. Room foundation** | Platform enum, panel, sessions, participants, room passes, lobby, room UI (video, audio, screen share, people, chat, notes, duration, connection status, leave/end), signed deep links, dashboard join buttons, webhooks, revocation, audit, headers, entitlements (Starter and Pro) | Candidate and panel can hold an interview end to end; non-panelists are refused; removal kicks a participant out; all feature tests and the Playwright join flow pass. |
| **2. Consent and transcription** | Consent UI and records, agent deployment on LiveKit Cloud, start/stop/withdraw, live transcript panel, segment ingest, retention purge, record views and deletion | Transcription never runs without full consent (tested); withdrawing stops it within 5 seconds in the spike environment and deletes the transcript and derived AI output in the same request; purge removes expired data. |
| **3. Worker and usage** | Database queue run from cron (G2), queued finalization, `UsageMeter`, plan limits, pilot cap with alerts | Jobs retry and fail visibly; the cap blocks new AI and transcription in tests; the admin sees month-to-date spend and the pilot usage report. |
| **After the pilot: plan limits** | Review the pilot report against costs and the margin you want; set the Free, Starter and Pro limits in `config/billing.php` and on the pricing page | Every limit is traceable to a pilot metric and a margin calculation. |
| **4. Rubrics, kits and scorecards** | Job rubric (AI draft plus approval), interview kit, scorecards, evaluation views | Scorecards follow the visibility rules; AI never writes ratings. |
| **5. Live co-pilot and summaries** | `InterviewAssistant` (follow-ups, coverage, summary, evidence) through `AiGateway`, the employer-only panel, AI output labelling and reporting | Redaction and data-minimization tests pass; every claim links to transcript segments; the candidate view has no AI anywhere. |
| **6. MCP server** | Passport, `Mcp::oauthRoutes`, `InterviewServer` tools, connected-clients page | An external client connects through OAuth and sees only allowed interviews; tool tests pass. |
| **7. Optional recording** | Audio or video egress to a private bucket, playback with short-lived URLs, retention | Recording needs consent and the Pro plan; files are deleted at expiry. |

Phases 2–3 and 4 can run in parallel once Phase 1 has landed.

---

## 15. Out of scope for this release

- An AI-led interviewer: the agent never speaks or asks questions.
- AI scores, rankings, or automatic stage moves or rejections.
- Phone dial-in, mobile apps, live streaming, breakout rooms and whiteboards.
- EU data residency (the bucket region and LiveKit region pinning can be added later).
- Polar usage-based billing for usage beyond the allowance (counted now, billed later).
- The Google Calendar/Meet integration in `docs/integrations/organization-google-calendar-meet-implementation.md`.
- Translation and non-English transcription tuning, beyond the speech-to-text language setting.

## 16. Risks still open

| Risk | Mitigation |
|---|---|
| The agent is a new non-PHP component | Keep it tiny (transcription only), deployed and versioned on LiveKit Cloud, behind a clear signed HTTP contract. The batch fallback exists. |
| The host later changes PHP version, or web and CLI PHP diverge | A deploy check fails when either is below 8.3. |
| Too few pilot organizations to set reliable limits | Extend the pilot before fixing permanent limits; keep the cap and alerts in place. |
| The cron-started worker is unreliable or killed by cPanel | Move to the managed worker (option B). Same database queue, no code change. |
| A withdrawal deletes evidence the team wanted | It's intended: the notice says so, panelists' own notes stay, and only a legal hold can stop the deletion. |
| Recruitment AI regulation (EU AI Act Annex III; NYC LL 144 if relevant) | Human decisions only, no scoring, transparency notices, logging. Legal review before selling outside Nigeria. |
| Cost spikes | Plan limits, the pilot cap, alerts, and blocking transcription and AI at the cap. |

## 17. Decision log

1. ~~Moderator access~~ **Decided 16 December 2026:** Owners and HR Managers may join any interview in their organization as moderators without being named. Every such join is written to the audit log (`moderator_joined`) and labelled "Moderator" for everyone in the room.
2. ~~Plan mapping~~ **Confirmed:** "Growth" is Pro, and Enterprise is a future fourth plan.
3. ~~Background worker~~ **Decided:** Laravel database queue driver, run by cron on cPanel (proved in G2).
4. ~~Speech-to-text~~ **Decided:** Deepgram through LiveKit Inference.
5. ~~Withdrawal~~ **Decided:** strict. Stop immediately, delete the session's transcript, derived AI output and affected recording, keep minimal audit events, and let the interview continue. Legal holds are the only exception.
6. ~~Starter AI~~ **Decided for the pilot:** 10 AI credits per organization per month. Reviewed with the other limits after the pilot.
7. ~~PHP~~ **Confirmed:** PHP 8.3 on the cPanel host, both web and CLI.
8. ~~Pro allowance~~ **Decided:** no allowance until the pilot report exists. Then Free, Starter and Pro limits are set from measured consumption and margins.
9. ~~Room access~~ **Decided 17 December 2026:** Starter and Pro both get the built-in interview room (Free does not). Starter room minutes have no allowance until the pilot report exists, like the Pro AI allowance; the platform cap and alerts apply meanwhile. Starter also gets consent-based transcription (decided the same day), with no minute allowance until the pilot report, under the same consent, withdrawal and 90-day retention rules as Pro. The live co-pilot, recording and MCP stay Pro only unless decided otherwise.

No confirmations are outstanding. What's left of Phase 0 is gates G2–G5 and spike checks S9 (Anthropic credit) and S10 (public host).

## 18. Sources

- LiveKit (Context7 `/websites/livekit_io`): webhook events, `RemoveParticipant` token revocation, `MutePublishedTrack`, agent dispatch, `lk.transcription` text streams, audio-only composite egress, data residency for egress buckets. Plans and pricing: [livekit.com/pricing](https://www.livekit.com/pricing).
- Laravel AI SDK (Context7 `/laravel/ai`): agents, `HasStructuredOutput`, provider and model overrides, queueing, provider support table (Anthropic for text; STT through OpenAI, ElevenLabs, Mistral or Groq), `Transcription::fromStorage()->diarize()`. [laravel.com/docs/ai-sdk](https://laravel.com/docs/ai-sdk); PHP ^8.3 per [packagist](https://root.packagist.org/packages/laravel/ai).
- Laravel MCP (Context7 `/laravel/mcp`): `Mcp::web`, `Mcp::oauthRoutes`, Passport dynamic client registration with the `mcp:use` scope, `shouldRegister`, tool annotations, `Server::tool()` testing.
- Codebase: `app/Enums/OrganizationPlan.php`, `config/billing.php`, `app/Services/Billing/PlanLimits.php`, `app/Support/OrganizationPermissions.php`, `app/Policies/InterviewPolicy.php`, `app/Services/InterviewService.php`, `app/Http/Controllers/InterviewResponseController.php`, `app/Http/Middleware/SecurityHeaders.php`, `resources/views/Pricing.blade.php`.
