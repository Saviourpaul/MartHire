# Interview Room and AI Interview Assistant: research and architecture proposal

Date: 16 December 2026. Status: **proposal only. No application code has been written or changed.**

Companion file: `reports/Interview room interface mock.html`, a static mock of the employer and candidate views. Open it in a browser and use the tabs at the top.

---

## 1. Summary

**Recommendation.**

**Video.** Build the room on a managed WebRTC service, used through its REST API and JavaScript SDK. Do not self-host an SFU, and do not try to embed Google Meet. **Daily** is the first choice. **LiveKit Cloud** is the runner-up. Put both behind a small `VideoProvider` interface so the vendor can be swapped.

**Laravel** stays the system of record. It decides who may join, mints short-lived room tokens, stores the session, transcript, AI notes and scorecard, and receives the vendor's webhooks. Nothing has to run as a daemon, which suits the current shared hosting: `QUEUE_CONNECTION=sync`, cron only, and no long-running processes.

**AI.**
- Put the AI behaviour in ordinary Laravel services (`InterviewAssistant`) that the policies authorize.
- Expose the same services in two ways:
  - **In-app:** buttons in the room and on the candidate page. These call the model provider from Laravel.
  - **Laravel MCP:** a `laravel/mcp` web server with organization-scoped tools, for recruiters who use an MCP client such as Claude Desktop or claude.ai connectors.
- MCP is a tool surface. It never carries video and never touches raw SQL.

**People decide.** The AI drafts questions, suggests follow-ups and summarizes. It never moves a pipeline stage, rejects anyone, or produces a hire/no-hire score on its own. Each scorecard is submitted by a person, and stage moves keep their current explicit confirmation.

**The reference image.** In it, the AI conducts the interview itself, asking questions out loud. This proposal builds a **human-led interview with an AI co-pilot** first. An autonomous voice interviewer is a separate, later option (Phase 6). It needs a realtime voice agent worker, and recruitment AI is a regulated high-risk use.

---

## 2. What exists today (code review)

| Area | Where | Findings |
|---|---|---|
| Model and table | `app/Models/Interview.php`, migration `2026_10_14_082338` | `organization_id`, `application_form_id`, `mode` (online/onsite), `platform`, `meeting_link` (free text, 2048), venue fields, `contact_*`, `start_at`/`end_at` (UTC, immutable), `timezone`, `status`, `candidate_response`, `version` (optimistic concurrency). `BelongsToOrganization` + `OrganizationScope`. **No room, participant, transcript, recording or evaluation columns.** |
| Enums | `InterviewMode` (Online, Onsite), `InterviewPlatform` (GoogleMeet, Zoom, MicrosoftTeams, Other), `InterviewStatus` (Scheduled, Rescheduled, Cancelled, Completed), `InterviewCandidateResponse` | A built-in room is naturally a new `InterviewPlatform::Marthire` case. Online interviews would then not need `meeting_link`. |
| Service | `app/Services/InterviewService.php` | `draft` / `schedule` / `reschedule` / `cancel` / `respond` / `complete`. Every write runs in `DB::transaction`, takes row locks on the organization, application and interview, re-runs `Gate::forUser()->authorize()` inside the transaction, increments `version`, writes an `ActivityLog`, queues the candidate email and calls `WorkflowNotificationService`. **This is a good base:** room provisioning and the end of a session should go through the same locking, authorization and activity pattern. |
| Controller | `app/Http/Controllers/OrganizationInterviewController.php` | Thin controller. It uses `Gate::authorize` and `LiveTables::mutation()` to refresh the live tables. Routes sit under `organisations.` with `auth`, `verified`, `role:organization`, `organization.onboarding.complete`, `active.account` and `throttle:candidate-email`. |
| Policy | `app/Policies/InterviewPolicy.php` | `view` allows the applicant who owns the application (active, verified, not deleted) **or** an organization member with `view_candidates`. `create`/`update`/`cancel` need `send_candidate_email`, and `complete` needs `move_candidates`. New `join`, `moderate` and `useAssistant` abilities belong here. |
| Permissions | `app/Support/OrganizationPermissions.php` | The roles are owner, hr_manager, recruiter, hiring_manager and interviewer. `submit_evaluations` and `view_all_evaluations` already exist, and `ApplicationFormPolicy::submitEvaluation()` / `viewEvaluations()` exist, **but there is no evaluation or scorecard model, table or UI**. A scorecard is a gap this work has to fill. |
| Workspace data | `app/Services/InterviewWorkspaceData.php` | Supplies the defaults for the scheduling form (timezones, contact, templates). It would gain a "Marthire room" option. |
| Emails | `EmailTemplateService`, `InterviewTemplateRenderer` (placeholder allow-list, and `meeting_link` is required for online templates), `CandidateMessageService`, `SendCandidateInterviewEmail`, `config/interviews.php` | Rendered messages are stored in `candidate_messages` together with signed confirm and decline URLs. **Every placeholder is HTML-escaped, and templates are validated against an allow-list.** For a Marthire room, `{{ meeting_link }}` should render as the candidate's join URL (section 5.3), so the existing templates keep working unchanged. |
| Signed links | `routes/web.php` (`signed`, `throttle:30,1`), `InterviewResponseController` | The links carry `version` and expire at `min(end_at, now + 30 days)`. The controller checks `version`, active status and that `end_at` is in the future. It returns `Cache-Control: no-store` and `Referrer-Policy: no-referrer`, and returns 403 if a different signed-in user opens it. **The same design fits a candidate join link.** |
| Notifications | `WorkflowNotificationService::interviewLifecycleChanged()` / `interviewResponded()` | These write to the durable inbox and the email outbox, then broadcast. Add `interviewStarted`, `candidateWaiting` and `summaryReady`. |
| Realtime | `WorkspaceUpdateBroadcaster`, `WorkspaceUpdated` (`ShouldBroadcastNow`), `routes/channels.php`, `docs/realtime/synchronous-workspace-broadcasts.md` | Invalidation events are restricted to the topics on an allow-list. Delivery is best-effort, with a 60-second polling fallback. That doc states **Reverb needs a persistent process**, which shared hosting may not provide. **The interview room must not depend on Reverb.** In-room signals go over the video vendor's data channel. Reverb (or polling) only refreshes the dashboards. |
| Audit | `app/Models/ActivityLog.php` | Immutable: updates and deletes throw. Every room event worth auditing can be stored as an `interview` activity. |
| Security headers | `app/Http/Middleware/SecurityHeaders.php` | `Permissions-Policy: camera=(), microphone=()` is set for **every** page, and the CSP has `frame-src 'self'` and a `connect-src` limited to self, Pusher and localhost:8080. **The room page cannot work until these are relaxed for that route only.** |
| Earlier plan | `docs/integrations/organization-google-calendar-meet-implementation.md` | A Calendar connection per organization plus a generated Meet link. It was never built. It still holds as an *optional* calendar sync later, but it does not give an in-app room (section 3.1). |
| AI / MCP | `composer.json`, `package.json` | **No `laravel/mcp`, `laravel/ai`, Anthropic/OpenAI SDK, or video SDK installed.** Laravel is v12.77.0, which satisfies `laravel/mcp` (needs `^12.41.1`). Local PHP is 8.2.12. `laravel/ai` needs PHP `^8.3` (section 8). |
| Live check | Playwright with Chrome, logged in as the seeded organization | The Interview stage of the candidate pipeline is empty for the seeded organization, so there was no interview card to inspect. Interview cards (`organisations/candidates/partials/interviews.blade.php`) show the platform and a "Join meeting" link that opens the external URL in a new tab. |

---

## 3. Live video options

### 3.1 Google Meet and Workspace

- **Meet REST API** (GA). It creates and reads meeting spaces, conference records, participants, recordings and transcripts after the meeting. It does **not** put a meeting UI inside your page.
- **Meet Add-ons SDK** (GA since January 2025). The direction is the reverse: it puts *your* app inside Meet.
- **Meet Embed SDK (Web).** It appears once in the release notes (August 2023). Its guide now returns 404, and developers are publicly asking whether it is GA, discontinued or renamed. **Treat it as unavailable.**
- **Meet Media API** (realtime streams). It was developer preview only, and a third-party tracker reports access ends on **15 January 2027**. Do not build on it.
- **White-label:** no. The user sees Google's UI and branding, needs a Google identity flow, and is subject to Workspace admin policy. On free accounts, group meetings are limited to 60 minutes.

**Verdict:** keep Meet as an *external link* option. The earlier Calendar/Meet plan can generate that link later. Meet cannot be the in-app room.

### 3.2 Self-hosted SFU (LiveKit OSS, mediasoup, Janus, Jitsi)

- **Capabilities:** full control, open source, unlimited branding, and no per-minute fee.
- **Needs:** an always-on Linux host with public UDP ports (for example 50000–60000), a TURN server (coturn) over TLS 443, Redis for multi-node setups, monitoring, autoscaling and security patching. mediasoup is a Node library, so you write the signalling server yourself.
- **Shared hosting fit: impossible.** PHP requests cannot hold UDP media, and shared hosts do not open those ports.
- **Cost:** a single small VPS costs roughly $20–60 a month, plus significant engineering and on-call time.

**Verdict:** worth revisiting only at very high volume, or if data residency requires it.

### 3.3 Managed and embedded SDKs

Prices are list prices found in December 2026 from vendor pages and aggregators. **Confirm each on the vendor's own page before budgeting.**

| Vendor | Integration | Free tier | Video price | Recording / transcription | Data-residency and compliance notes | Fit for Marthire on shared hosting |
|---|---|---|---|---|---|---|
| **Daily** | REST API plus `daily-js`: a custom call object for our own UI, or the Prebuilt iframe | 10,000 participant-min/mo | ~$0.004/participant-min (one official snippet shows $0.0059 for *unmuted* minutes; to be confirmed) | Cloud recording ~$0.0135/min. **Transcription is started by REST** (Deepgram) and can be kept in the EU (`transcription_geo: "eu"`); live captions reach clients as events, and a `transcript.ready-to-download` webhook delivers the WebVTT file | HIPAA tier available; EU transcription geo | **Best.** Everything is REST and webhooks, so nothing has to run on our side. Meeting tokens can be self-signed JWTs or created by REST, and support `room_name`, `nbf`, `exp`, `eject_at_token_exp`, `is_owner` and `user_id`. |
| **LiveKit Cloud** | Open-source protocol; `livekit-client` JS and a PHP server SDK (tokens are signed locally) | Build plan: 5,000 participant-min, 100 concurrent participants, 5 agent sessions | Ship plan $50/mo includes 150k min, then $0.0005/min (very low) | Egress (recording) is metered, and video transcode is $0.02/min after the included minutes. **Live transcription and AI need an *Agent* worker** (Python or Node), either run by us or deployed on LiveKit Cloud agents ($0.01/agent-min after the included minutes) | Can be self-hosted later for no lock-in | **Good.** Tokens work in PHP. Transcription and the AI-interviewer path need an agent worker hosted elsewhere. Best long-term option if we build the voice AI interviewer (Phase 6). |
| **Whereby Embedded** | iframe or web component, with a "Rooms" REST API | 2,000 participant-min | Build plan $9.99/mo plus $0.004/min | Recording $0.01/min; transcription and captions ~$0.0065/unmuted min | EU company (Norway), GDPR-oriented | Good for a fast iframe launch, but the UI is harder to shape like the reference image. |
| **Vonage Video API** (formerly OpenTok) | JS SDK plus REST | Trial credit | $0.0041/participant-min up to 25 publishers | Composed archive $0.035/min | Mature, enterprise | Workable; more expensive and older developer experience. |
| **Agora** | JS SDK plus REST | 10,000 min/mo | HD $3.99 per 1,000 min | Cloud recording and STT are separate products | Large presence in APAC and China | Workable; more complex token and channel model. |
| **100ms** | JS SDK plus REST | 10,000 min/mo | ~$0.017/peer-min for Full HD (aggregator figure) | Recording and transcription available | – | More expensive per minute. |
| **Twilio Video** | JS SDK | – | Per-participant-min | Recording add-ons | The end-of-life announced for December 2026 was **reversed** in October 2024, and the product is still updated in 2026. | Viable, but the earlier announcement makes long-term commitment uncertain. |

**Scale check.** A 45-minute interview with two people uses 90 participant-minutes. At 500 interviews a month that is 45,000 participant-minutes. On Daily it costs about $140 a month before the free tier, plus transcription. On LiveKit Ship it fits inside the $50 plan.

### 3.4 Recommendation

1. **Daily** for Phases 1–4.
   - The PHP backend only needs `Http::` calls and a webhook controller.
   - Server-side transcription with an EU option removes the hardest moving part.
   - `daily-js` call objects let us build the Manatal-style layout ourselves.
2. **LiveKit Cloud** if the team wants the lowest per-minute price, or chooses to build the AI voice interviewer.
3. A thin `App\Contracts\VideoProvider` interface with `createRoom`, `issueToken`, `endRoom`, `startTranscription` and `verifyWebhook`. Nothing outside the adapter should depend on vendor-specific types.

---

## 4. Proposed architecture

```
 Browser (employer)                Browser (candidate)
  Blade + Alpine + daily-js         Blade + Alpine + daily-js
        │  ▲  media (WebRTC/TURN)        │  ▲
        ▼  │                             ▼  │
 ┌──────────────── Video vendor (Daily / LiveKit Cloud) ───────────────┐
 │ rooms · SFU · TURN · data channel · transcription · recording       │
 └───────┬──────────────────────────────▲──────────────────────────────┘
   webhooks (signed)                REST (create room, token, start STT, end)
         ▼                              │
 ┌────────────────────── Laravel (system of record) ───────────────────┐
 │ InterviewRoomController  → InterviewRoomService → VideoProvider     │
 │ InterviewPolicy (join/moderate/useAssistant) + OrganizationContext  │
 │ InterviewSession, Participant, TranscriptSegment, Scorecard models  │
 │ InterviewAssistant (prep, follow-ups, summary, rubric evaluation)   │
 │   ├── in-app endpoints  (room side panel, candidate page)           │
 │   └── Laravel MCP server (/mcp/interviews, OAuth, scoped tools)     │
 │ ActivityLog · WorkflowNotificationService · WorkspaceUpdateBroadcaster │
 └───────────────────────────────┬─────────────────────────────────────┘
                                 │ HTTPS (server-side only)
                         AI model provider (e.g. Anthropic Claude)
```

### 4.1 Responsibilities

| Layer | Owns | Never does |
|---|---|---|
| **Video vendor** | Media transport, SFU, TURN/NAT traversal, bandwidth adaptation, the data channel, transcription execution, recording storage until we pull it | Decide who is allowed in. It only trusts tokens Laravel signs. |
| **Laravel** | Identity, tenancy, authorization (policies), the session lifecycle, tokens with tight `nbf`/`exp`, consent records, transcript and summary storage, scorecards, pipeline moves, notifications, audit, retention and purge | Proxy media, or hold sockets open |
| **MCP server** (`laravel/mcp`, inside the same app) | A typed, authenticated, organization-scoped *tool surface* over `InterviewAssistant` and read models | Video. Raw SQL. Writing hiring decisions. Hiding tools it cannot authorize (it hides them with `shouldRegister`, and checks again inside `handle`). |
| **AI model** | Language work: drafting questions, follow-ups, summaries, and rubric-aligned evidence extraction with quotes from the transcript | Final decisions. Calling the database directly. Seeing data outside the single interview it was given. |

### 4.2 Why the in-app assistant does not call our own MCP endpoint over HTTP

- The room side panel calls `InterviewAssistant` directly: one authorized request, the user's session, and no token hand-off.
- The MCP tools are thin adapters over the same service methods. The same policy checks therefore apply on both paths, and one test suite covers both.
- Exposing MCP still delivers the request ("AI through Laravel MCP"): recruiters who use an MCP client get the same capabilities outside the browser.
- Later we could let the model drive the tools itself, through the Anthropic API MCP connector pointed at `/mcp/interviews` with a short-lived token. Because the tools are already MCP, that needs no redesign.

### 4.3 Session flow (one interview)

1. **Schedule** (existing form). The employer picks **"Marthire Interview Room"**. `InterviewService::schedule()` saves the interview as today. No vendor call is made at scheduling time, so there is nothing to roll back.
2. **Invite.** The candidate email's `{{ meeting_link }}` is a **signed, versioned join URL**: `interviews/{interview}/room?version=N&signature=…`. It expires at `end_at + grace`, mirroring the confirm and decline links. Rescheduling increments `version`, which invalidates the old link.
3. **Prepare (AI).** The interviewer clicks "Prepare interview kit". `InterviewAssistant::prepare()` reads the job's requirements, screening answers and profile. These are only the fields the actor is allowed to see. It returns proposed questions grouped by competency, which a person edits and saves.
4. **Lobby.** Both sides open the room page. The lobby is fully client-side: device check, preview, mute and camera toggles before joining. It also shows the **recording/transcription consent** notice.
5. **Join.** The browser `POST`s `organisations/interviews/{interview}/room/token` (employer) or the signed candidate endpoint. Laravel:
   - re-authorizes with the `join` ability, the time window (from `start_at - 15 min` to `end_at + 30 min`) and status;
   - creates or reuses the provider room (idempotent on `interview_sessions.provider_room`);
   - returns a token **bound to one room, one participant identity and a short lifetime**. Only employer members with `moderate` receive owner/host rights.
6. **In the interview.** Video, audio, screen share, chat and raise-hand all travel over the vendor's SFU and data channel.
   - If consent was given by every party, the host starts transcription, and Laravel calls the vendor's REST endpoint.
   - Live caption events appear in both clients' transcript panels.
   - Final transcript segments reach Laravel in one of two ways. (a) The webhook delivers the finished file. (b) Every 20–30 seconds, the host browser posts the finalized lines it received to `…/room/transcript`, which is idempotent per segment ID. That second route gives the co-pilot near-live context without a server-side socket.
7. **Co-pilot.** The interviewer presses "Suggest follow-up" or "Check coverage". The assistant answers in the employer's side panel only. **The candidate's view has no AI panel.**
8. **End.** The host presses "End interview for everyone". Laravel ends the provider room, which ejects every token, stops transcription, and records `ended_at`, the participants and durations. The candidate's "Leave" only disconnects that candidate.
9. **After the interview.** The `transcript.ready` webhook arrives (verified by signature, idempotent per event ID). Laravel stores the transcript and runs `InterviewAssistant::summarize()` synchronously in that request, so no queue worker is needed. A timeout is set, plus a retry button. The summary, strengths, concerns and evidence quotes appear in the Assessment tab marked **"AI draft — verify against transcript"**.
10. **Scorecard.** Each interviewer submits their own scorecard (rubric ratings and notes). The AI may pre-fill evidence, but never the rating. Scorecards from other members are visible only with `view_all_evaluations`.
11. **Pipeline.** The existing `complete` action and the explicit Selected/Rejected move stay as they are, performed by a person with `move_candidates`/`select_candidates`. The AI never calls these.

### 4.4 AI features and the matching MCP tools

Every tool resolves the interview with `OrganizationScope` active, runs `Gate::forUser($request->user())->authorize(...)`, returns only fields the actor may view, and writes an `ActivityLog` row (`type=interview_ai`, recording the tool name, interview ID and token counts, **but no prompt or response text**).

| Capability | Service method | MCP tool | Annotations | Policy ability |
|---|---|---|---|---|
| List my upcoming interviews | `InterviewReadModel::upcomingFor()` | `list-upcoming-interviews` | IsReadOnly | `viewAny` + `view_candidates` |
| Interview brief (job, stage, schedule, previous notes) | `InterviewReadModel::brief()` | `get-interview-brief` | IsReadOnly | `view` |
| Generate an interview kit | `InterviewAssistant::prepare()` | `generate-interview-kit` | IsReadOnly (draft only) | `useAssistant` |
| Suggest follow-ups from the latest transcript | `InterviewAssistant::followUps()` | `suggest-follow-ups` | IsReadOnly | `useAssistant` + interview in progress |
| Coverage check (which competencies are not yet covered) | `InterviewAssistant::coverage()` | `check-question-coverage` | IsReadOnly | `useAssistant` |
| Post-interview summary | `InterviewAssistant::summarize()` | `summarize-interview` | IsIdempotent | `useAssistant` + transcript exists |
| Evidence against the rubric (quotes only, no score) | `InterviewAssistant::evidence()` | `extract-rubric-evidence` | IsReadOnly | `useAssistant` |
| Save my scorecard *draft* | `ScorecardService::saveDraft()` | `save-scorecard-draft` | IsIdempotent | `submitEvaluation` (submitting is UI-only) |

**Deliberately missing:** tools to move a stage, reject, send email, or read documents in bulk or across interviews, and any SQL or "query" tool.

**Prompt-injection guard.** Transcript text and CV text are user-controlled. Wrap them as quoted data, tell the model to treat them only as evidence, validate the output against a JSON schema, and limit tools to read-only. Any write a model proposes needs a person to click.

---

## 5. Data model and route changes (proposed, not built)

### 5.1 New and changed tables

| Table | Key columns | Notes |
|---|---|---|
| `interviews` (alter) | `room_enabled` (bool), `recording_policy` (`off`/`transcript`/`transcript_and_video`), `assistant_enabled` (bool) | Add `InterviewPlatform::Marthire`. Keep `meeting_link` for external platforms only. |
| `interview_sessions` | `id` (ULID), `organization_id`, `interview_id`, `interview_version`, `provider`, `provider_room` (unique), `status` (`open`/`live`/`ended`/`failed`), `opened_at`, `started_at`, `ended_at`, `ended_by`, `provider_session_id` | One row per session. A rescheduled interview gets a new row, so sessions are never reused across versions. `BelongsToOrganization`. |
| `interview_participants` | `session_id`, `organization_id`, `user_id`, `role` (`host`/`interviewer`/`candidate`/`observer`), `provider_participant_id`, `joined_at`, `left_at`, `duration_seconds`, `consent_recorded_at`, `consent_version` | Filled in from tokens plus the vendor's participant webhooks. Consent is recorded per person. |
| `interview_panelists` | `interview_id`, `organization_member_id`, `role` | Who on the team may join. Today any member with `view_candidates` could join. |
| `interview_transcripts` | `session_id`, `organization_id`, `language`, `source` (`provider_file`/`live_segments`), `status`, `storage_path` (encrypted disk), `purge_after` | The full text stays out of `ActivityLog`. |
| `interview_transcript_segments` | `transcript_id`, `segment_uid` (unique), `speaker_role`, `speaker_participant_id`, `started_ms`, `ended_ms`, `text` (encrypted cast) | Idempotent ingest. |
| `interview_kits` | `interview_id`, `organization_id`, `questions` (json), `generated_by_ai` (bool), `approved_by`, `approved_at` | The prepared questions. A person edits and approves them. |
| `interview_ai_outputs` | `interview_id`, `organization_id`, `kind` (`summary`/`follow_ups`/`coverage`/`evidence`), `content` (json, encrypted), `model`, `prompt_version`, `input_tokens`, `output_tokens`, `created_by`, `status` | Clearly marked as AI drafts. Each output is versioned by prompt template. |
| `interview_scorecards` | `interview_id`, `organization_id`, `application_form_id`, `author_member_id`, `ratings` (json, keyed by rubric competency), `notes`, `recommendation` (`strong_yes`…`strong_no`, set by a person), `status` (`draft`/`submitted`), `submitted_at` | Fills the existing `submit_evaluations` / `view_all_evaluations` gap. Unique per (interview, author). |
| `job_interview_rubrics` | `job_id`, `organization_id`, `competencies` (json: name, description, weight) | Lets the AI and the scorecard use the same criteria. It can be generated from the job description, then edited by a person. |
| `video_webhook_events` | `provider`, `event_id` (unique), `type`, `received_at`, `processed_at`, `payload_hash` | Deduplicates webhooks. Prune with `model:prune`, like the Polar webhooks. |

### 5.2 Routes (sketch)

```
# employer (existing organisations.* group + active.account)
GET   organisations/interviews/{interview}/room              room.show        (can:join)
POST  organisations/interviews/{interview}/room/token        room.token       (can:join, throttle:room-token)
POST  organisations/interviews/{interview}/room/transcription room.transcribe (can:moderate)
POST  organisations/interviews/{interview}/room/transcript   room.segments    (can:moderate, idempotent)
POST  organisations/interviews/{interview}/room/end          room.end         (can:moderate)
POST  organisations/interviews/{interview}/assistant/{action} assistant.run   (can:useAssistant, throttle:ai)
GET|PUT organisations/interviews/{interview}/scorecard       scorecard.*      (can:submitEvaluation)

# candidate (signed + versioned, like interviews.response; must match the signed-in applicant if any)
GET   interviews/{interview}/room                            interviews.room        (signed, throttle:30,1)
POST  interviews/{interview}/room/token                      interviews.room.token  (signed, throttle)
POST  interviews/{interview}/room/consent                    interviews.room.consent

# applicant dashboard shortcut (auth): redirects to a freshly signed room URL
GET   client/interviews/{interview}/join

# vendor webhooks (no CSRF, signature-verified, idempotent)
POST  webhooks/video/{provider}

# MCP (laravel/mcp)
Mcp::web('mcp/interviews', InterviewServer::class)->middleware(['auth:api', 'throttle:mcp'])
```

### 5.3 Small but important changes

- **`SecurityHeaders`:** on the room routes only, allow `Permissions-Policy: camera=(self), microphone=(self), display-capture=(self)` and add the vendor's origins to `connect-src` (wss/https) and to `frame-src` if Prebuilt is used. All other pages keep `camera=()`.
- **`InterviewTemplateRenderer`:** for a Marthire-room interview, `meeting_link` renders the signed join URL. Add an optional `{{ join_instructions }}` placeholder.
- **`WorkspaceUpdateBroadcaster::TOPICS`:** add `interview-room` so dashboards can show "Candidate is waiting" and "Live now".
- **`AccountDataPurgeService`:** extend it to transcripts, AI outputs, scorecards and provider recordings (a vendor DELETE call).

---

## 6. Security model

| Concern | Control |
|---|---|
| **Participant authentication** | Employers use the session login plus the `InterviewPolicy::join` check (active membership, `view_candidates`, panelist or `moderate`). Candidates use the signed, versioned URL, and if they are signed in they must be the application owner (as in `InterviewResponseController`). Optionally, add a 6-digit code emailed to the applicant before the first join. |
| **Tokens** | Minted server-side for one room only, with `user_id` set to our participant ID, `nbf` = window start, `exp` ≤ 2 hours and `eject_at_token_exp`. Owner rights only for `moderate`. Never stored in `candidate_messages` or logs. Responses are sent with `Cache-Control: no-store`. |
| **Tenant isolation** | Every room route binds `Interview` without the organization scope, as today, then authorizes after `InitializeOrganizationContext`. The provider room name is an opaque ULID, never an organization or candidate name. Webhook handlers look up the session by `provider_room` and then `runInOrganization()`. MCP tools resolve through `OrganizationScope`, and a cross-organization ID returns 404. |
| **Unique sessions** | One `interview_sessions` row per interview version. The room is created on first join with an idempotency key. Rescheduling or cancelling closes it, and cancelling also calls the vendor's `endRoom`. |
| **Camera and microphone** | Permission is requested only on the room page, after a user gesture in the lobby. Denied or blocked states have their own help text. Nothing is captured before the user clicks "Join". |
| **Recording and transcription consent** | Off by default per organization. Turned on per interview by the scheduler and stated in the invitation. Each participant acknowledges it in the lobby, with the version stored. Transcription starts only when every present participant has consented. A visible "Transcribing" indicator for everyone. Video recording is optional and later. |
| **Candidate data protection** | Transcripts and AI outputs are encrypted at rest (encrypted casts or an encrypted disk), with retention (`purge_after`, for example 180 days, set per organization) and included in deletion and purge. Choose EU transcription and AI regions where needed. Send only the minimum: name, job and transcript, never documents unless the user picks them. Update the privacy policy and terms. Data processing agreements with the video and AI vendors. |
| **AI tool authorization** | Policies in every tool's `handle`, plus `shouldRegister` to hide tools. Read-only by default. No stage-change, email or SQL tools. Per-user and per-organization rate limits in Redis (`throttle:ai`, `throttle:mcp`). Plan gating through the existing billing policy. The MCP OAuth tokens (Passport) are scoped to `mcp:interviews` and revocable from the profile page. |
| **AI safety and fairness** | The output schema never includes protected characteristics. The prompt tells the model not to infer them. Evidence must quote the transcript. A "flag an issue" control on every AI output. Recruitment AI is **high-risk under the EU AI Act** (Annex III) and in scope for NYC Local Law 144 if used for automated decisions. Keeping decisions with people and labelling AI output as advisory keeps us on the safer side, but needs legal review before launch in those markets. |
| **Webhooks** | Vendor signature or HMAC checks, timestamp tolerance, deduplication on `event_id`, CSRF exemption only for that path, and safe error codes. |
| **Reconnection** | The client SDK reconnects ICE automatically. Our UI shows a "Reconnecting…" state. If the token expires mid-call, the client asks for a fresh one with the same identity. A page refresh mid-interview rejoins the same session. Host disconnects don't end the room; the room ends when `end_at + 30 min` passes or a host ends it. |
| **Audit trail** | Immutable `ActivityLog` entries: `interview_room_opened`, `participant_joined/left`, `transcription_started/stopped`, `consent_recorded`, `room_ended`, `ai_output_generated`, `scorecard_submitted`. These carry IDs and counts, never transcript text. |

---

## 7. Infrastructure, costs and dependencies

**Fits current hosting:** everything in the Laravel app runs as plain HTTP requests plus cron. Transcription runs at the vendor. AI calls are synchronous, with a 30–60 second timeout, triggered by a user click or a webhook.

**Optional later:**
- a real queue worker, or the existing `schedule:run` with `queue:work --stop-when-empty`, so summaries can be retried;
- a reachable Reverb (or a hosted Pusher-compatible service) for instant "candidate waiting" alerts. Polling every 10 seconds on the dashboard works meanwhile.

**New dependencies (when implementation starts):**
- `daily-js` (npm), or `livekit-client` plus `agence104/livekit-server-sdk` for LiveKit;
- `laravel/mcp`;
- `laravel/passport`, only if outside MCP clients use OAuth. Sanctum personal tokens are enough for a pilot;
- either `anthropic-ai/sdk` (PHP) or `laravel/ai`. `laravel/ai` needs **PHP 8.3+**; local PHP is 8.2.12, so check the production PHP version.

**Monthly cost estimate** (500 interviews of 45 minutes, two participants each):

| Item | Assumption | ≈ USD/month |
|---|---|---|
| Daily video | 45,000 participant-min − 10,000 free, × $0.004 | **$140** |
| Daily transcription | 22,500 interview-min × ~$0.004–0.006 (Deepgram-based; confirm) | **$90–135** |
| AI: kit + 3 follow-ups + summary per interview | ~5 calls × ~8k input / 1k output tokens. Claude Sonnet 5.5 at $2 in / $10 out per million tokens ≈ $0.13 per interview. Claude Opus 5.5 at $4 / $20 ≈ $0.26 | **$65–130** |
| Recording (optional, off by default) | Video recording at ~$0.0135/min | +$300 if turned on for all |
| **Total without recording** | | **≈ $300–400** |

LiveKit Cloud (Ship) would cover the same video for about $50, but transcription needs an agent: about $0.01 per agent-minute (≈ $225) plus speech-to-text. Pilot volumes (≤ 100 interviews a month) stay largely inside the free tiers, apart from AI tokens.

---

## 8. Risks

| Risk | Likelihood / impact | Mitigation |
|---|---|---|
| Vendor lock-in or price change | Medium / Medium | `VideoProvider` interface; Daily and LiveKit adapters are both feasible; we hold our own copy of the transcript |
| Corporate firewalls block WebRTC | Medium / High for some candidates | The vendor's TURN over TLS 443; the lobby connectivity test; keep the external Meet/Zoom option |
| Weak candidate devices or networks | Medium / Medium | Simulcast and adaptive bitrate; an audio-only fallback button; a phone dial-in later (both vendors support PSTN) |
| Transcripts are sensitive personal data | High / High | Consent, encryption, retention, EU geo, DPAs, deletion via `AccountDataPurgeService` |
| AI hallucination or bias affects hiring | Medium / High | Advisory labelling, mandatory evidence quotes, no AI scores, human-only decisions, prompt versioning, sampled reviews, legal review (EU AI Act, NYC LL 144) |
| Prompt injection through CVs or transcripts | Medium / Medium | Content treated as data, schema-validated output, read-only tools, no autonomous writes |
| Sync AI calls exceed PHP or host timeouts | Medium / Low | Short structured prompts, streaming to the panel where possible, a 60-second limit, a "retry" button, and a queue worker later |
| Shared host limits on outbound HTTPS or execution time | Low / High | Test outbound requests to the vendor and AI hosts early (Phase 0) |
| Reverb not running in production | Unknown / Low for the room | The room doesn't depend on it; dashboards poll |
| Scope creep into an autonomous AI interviewer | Medium / High | A separate Phase 6 with its own go/no-go |

---

## 9. Phased plan

**Exploration (no production code)**

- **Phase 0. Spikes and decisions (about 1 week).**
  - Throwaway prototype branch: create a Daily and a LiveKit room from `php artisan tinker`, then join from two browsers with a minimal custom UI.
  - Measure connection setup behind a corporate VPN.
  - Run a sample transcription with the EU geo setting.
  - Test outbound HTTPS and execution-time limits on the real host.
  - Run one Claude summary on a synthetic transcript and record latency and cost.
  - Output: the vendor decision, the consent policy text, and the AI provider and model.
- **Phase 0b. Legal and product.** Update the privacy policy and terms, sign DPAs, choose retention defaults, and do an EU AI Act and LL 144 assessment if relevant. Run `impeccable init` to record PRODUCT.md and DESIGN.md before building the UI.

**Implementation**

1. **Phase 1. Room MVP.**
   - `InterviewPlatform::Marthire`, sessions and participants, `VideoProvider` with the Daily adapter, token endpoints, a lobby with device test and consent, and the room (video, mute, camera, screen share, leave, host end).
   - Signed candidate join link in the existing emails, and "Join" buttons on the employer candidate page and the applicant dashboard.
   - Webhooks plus the audit trail, and route-scoped CSP and Permissions-Policy.
   - Pest feature tests for policy, tenancy, signature and versioning, and a Playwright check of the join flow with fake media.
2. **Phase 2. Transcription.** Start and stop with consent gating, a live transcript panel, segment ingest, the webhook file import, encryption, retention, and purge.
3. **Phase 3. Scorecards and rubrics.** Job rubrics, per-interviewer scorecards, the evaluation views behind the existing permissions, and an "after interview" checklist that links to the current complete and stage actions.
4. **Phase 4. AI assistant (in-app).** Interview kit generation, live follow-up and coverage suggestions (employer only), the post-interview summary with strengths, concerns and evidence, AI output storage and labelling, rate limits and plan gating.
5. **Phase 5. Laravel MCP server.** `InterviewServer` with the read-only and draft tools listed in section 4.4, OAuth via Passport (or Sanctum tokens for a pilot), a token management UI, and MCP tests using `Server::tool()`.
6. **Phase 6 (optional, separate go/no-go). AI-led screening interviews,** as in the reference image. This needs a realtime voice agent: LiveKit Agents or Daily's Pipecat Cloud. It needs explicit candidate notice and an opt-out to a human, and bias monitoring.

---

## 10. Decisions needed from you

1. **Video vendor.** Daily (recommended), LiveKit Cloud, or Whereby. Do you want to keep Google Meet, Zoom and Teams as external options? (Recommended: yes.)
2. **UI build.** A custom `daily-js` UI matching the reference (recommended), or the vendor's prebuilt iframe for a faster but less branded start.
3. **Transcription and recording.** Transcription on by default or opt-in per interview? Video recording at all? Retention period? EU-only processing?
4. **AI model provider.** For example Anthropic Claude (Sonnet 5.5 for live suggestions, Opus 5.5 for summaries) or another provider. Do you require zero data retention or EU inference?
5. **AI integration library.** The official Anthropic PHP SDK, or `laravel/ai`, which needs PHP 8.3+. What PHP version runs in production?
6. **MCP access.** Which external clients, and what authentication: Passport OAuth (full MCP clients) or Sanctum personal tokens (simpler, for a pilot)?
7. **Scope of the AI.** Human-led co-pilot only (recommended), or also plan for the AI-led interviewer in Phase 6?
8. **Who may join.** Any member with `view_candidates`, or only named panelists?
9. **Plans and budget.** Which subscription plans include the room and the AI? What is the monthly ceiling (about $300–400 at 500 interviews)?
10. **Hosting.** Can production run a queue worker or Reverb, or should v1 assume cron-only? (This proposal assumes cron-only.)

---

## 11. Sources

- Daily pricing: [daily.co/pricing/video-sdk](https://www.daily.co/pricing/video-sdk/), [daily.co/pricing/webrtc-infrastructure](https://www.daily.co/pricing/webrtc-infrastructure). Meeting tokens, `transcription/start`, and the `transcript.ready-to-download` webhook (Context7 `/websites/daily_co_reference_rest-api`).
- LiveKit Cloud: [livekit.com/pricing](https://www.livekit.com/pricing), [docs.livekit.io/cloud/quotas-and-limits](https://docs.livekit.io/cloud/quotas-and-limits), [kb.livekit.io pricing guide](https://kb.livekit.io/articles/3947254704-understanding-livekit-cloud-pricing). Token endpoint (PHP example) via Context7 `/websites/livekit_io`.
- Whereby Embedded: [whereby.com/information/embedded/pricing](https://whereby.com/information/embedded/pricing).
- Vonage: [vonage.com/communications-apis/video/pricing](https://www.vonage.com/communications-apis/video/pricing/), [participant pricing FAQ](https://api.support.vonage.com/hc/en-us/articles/6646227378204-How-does-participant-based-video-pricing-work).
- Agora: [agora.io/en/pricing/video-calling](https://www.agora.io/en/pricing/video-calling). 100ms: [100ms buying guide](https://www.100ms.live/blog/buying-guide-pricing), [toolradar summary](https://toolradar.com/tools/100ms/pricing).
- Twilio Video status: [Twilio changelog — Video will remain a standalone product](https://www.twilio.com/en-us/changelog/-twilio-video-will-remain-a-standalone-product), [bloggeek analysis](https://bloggeek.me/twilio-programmable-video-back/).
- Google Meet: [Meet SDK and API overview](https://developers.google.com/meet/overview), [Meet REST API release notes](https://developers.google.com/workspace/meet/release-notes?hl=en), [Embed SDK forum question](https://discuss.google.dev/t/meet-embed-sdk-web-current-access-production-availability-and-pricing/408526), [Add-ons SDK announcement](https://workspaceupdates.googleblog.com/2024/09/google-meet-add-ons-sdk-is-now-available.html), [Meet access requirements](https://Support.Google.com/meet/answer/7317473), [releasebot tracker (Media API shutdown date)](https://releasebot.io/updates/google/google-meet).
- Deepgram (transcription engine behind Daily): [deepgram.com/pricing](https://deepgram.com/pricing).
- Laravel MCP: [github.com/laravel/mcp](https://github.com/laravel/mcp) via Context7 `/laravel/mcp` (requirements `illuminate/* ^12.41.1|^13.0`, `Mcp::web()->middleware('auth:api')`, `shouldRegister`, tool annotations, `Server::tool()` testing).
- Laravel AI SDK: [laravel.com/docs/ai-sdk](https://laravel.com/docs/ai-sdk), [packagist laravel/ai](https://root.packagist.org/packages/laravel/ai).
- Claude model prices: Anthropic API pricing as of November 2026 (Opus 5.5 $4/$20, Sonnet 5.5 $2/$10, Haiku 5.5 $0.10/$0.50 per million tokens).

Most vendor figures above came from search snippets and aggregators. **Re-check them on each vendor's page before committing to a budget.**
