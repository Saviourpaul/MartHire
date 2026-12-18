# Interview Room: Phase 1 build plan (room foundation)

Scope from the spec (section 14): candidate and panel can hold an interview end to end in a Marthire room; non-panelists are refused; removal kicks a participant out; feature tests and the Playwright join flow pass. **No transcription, consent, AI, recording or MCP in this phase** (Phases 2–7).

Decisions that apply here:
- **Plans:** the room is on **Starter and Pro** (decided 17 Dec 2026). Free is refused with `402`.
- **Where:** built on a new branch in its own worktree, cut from `staging` **after** the uncommitted billing/security work is committed, because Phase 1 edits five of those files (`OrganizationPermissions`, `config/billing.php`, `PlanLimits`, `SecurityHeaders`, `composer.json/lock`, interview `_form`).
- **No inline role checks** (standing rule): every rule goes through `OrganizationPermissions` and `InterviewPolicy`; views use `@can`.
- **LiveKit SDK:** `agence104/livekit-server-sdk` ^1.3 for tokens and RoomService (proved in the spike). Webhook verification uses its `WebhookReceiver`.

## Slices, in build order

Each slice is test-first (Pest feature tests at the HTTP seam, `FakeVideoRoomProvider` instead of LiveKit) and leaves the suite green.

| # | Slice | Main files | Tests prove |
|---|---|---|---|
| 1 | **Platform and entitlement** | `InterviewPlatform::Marthire`; `meeting_link` nullable for it (migration); `config/billing.php` `features.interview_room` (free false, starter/pro true); `InterviewEntitlements::allows()` on top of `PlanLimits`; scheduling form option | Scheduling a Marthire interview without a link works; Free sees the option disabled with an upgrade message; Starter and Pro can pick it |
| 2 | **Panel** | `interview_panelists` migration + model (`BelongsToOrganization`); `InterviewPanelService` (`add`, `remove`, `forInterview`); scheduler becomes host; panel field on the form; permissions `manage_interviews`, `join_interviews`; policy `managePanel`; `ActivityLog` `panelist_added/removed` | Unique per user; cross-org users refused; only `managePanel` can edit; audit rows carry IDs only |
| 3 | **Sessions, participants and the provider seam** | `interview_sessions`, `interview_participants` migrations + models (ULIDs); `VideoRoomProvider` contract, `LiveKitRoomProvider`, `FakeVideoRoomProvider`; `config/services.php` `livekit` keys | Session per (interview, version); room name is an opaque ULID; `max_participants` and `empty_timeout` set on first join |
| 4 | **Join policy and room passes** | `InterviewPolicy::join`, `moderate`; `InterviewRoomService::openFor` (lock, session, participant, pass); `POST …/room/pass` (employer and candidate); errors 403/409/410/402/429; `Cache-Control: no-store`; throttle `room-pass` | The access matrix in spec §13 (role × panelist × window × status × version × plan), cross-org 404, seeing a candidate grants nothing, `roomAdmin` only for moderators, TTL ≤ 2 h and ≤ end + 30 min, token never stored or logged, `moderator_joined` audited |
| 5 | **Signed links and candidate entry** | `meeting_link` rendered as a signed, versioned deep link in `InterviewTemplateRenderer`; `GET interviews/{interview}/room` (signed → login → policy) | Old version gives 410; another applicant or an employer gets 403; link expiry is `end_at + 30 min` |
| 6 | **Lobby and room UI** | Blade views from the approved mock (`reports/Interview room interface mock.html`): lobby (device preview, mic meter with a silent-mic warning, audio-only join), employer and candidate rooms (video stage, strip, controls, people, chat, notes, elapsed time, 5-minute warning, connection state, leave/end); `resources/js/interview-room.js` (Alpine + `livekit-client`) — copies the spike's button-state handling (`action()` guard, `syncButtons`, reduced motion) | Pages render for allowed users only; no AI panel or co-pilot tile in Phase 1 (it arrives with Phase 5) |
| 7 | **Chat and notes** | `interview_chat_messages`, `interview_notes` (encrypted bodies); `POST …/room/chat` (throttled), `GET|PUT …/room/notes` (panelists only) | Chat stored and visible to participants; notes private to the author; candidate cannot read notes |
| 8 | **End, remove and revoke** | `room.end` (`moderate`), `room.remove`; `RemoveParticipant` + `DeleteRoom` via the provider; revocation on panelist removal, cancel, reschedule and member deactivation | Removed panelist's next pass is refused and the provider saw `removeParticipant`; end closes the room for everyone and writes `room_ended` |
| 9 | **LiveKit webhooks** | `POST webhooks/livekit` (no CSRF), signature check, `video_webhook_events` dedupe; `room_started`, `room_finished`, `participant_joined/left` update session and participant times; dashboards notified through `WorkspaceUpdateBroadcaster` | Bad signature 401; duplicate ignored; `room_finished` ends the session; joined/left times and `connected_seconds` recorded |
| 10 | **Headers** | `SecurityHeaders`: on room routes only, `Permissions-Policy camera=(self), microphone=(self), display-capture=(self)`, CSP `connect-src wss://*.livekit.cloud https://*.livekit.cloud`, `media-src 'self' blob:`, `worker-src 'self' blob:` | Room routes have the media policy; every other page keeps `camera=()` (extend `SecurityHeadersTest`) |
| 11 | **Join buttons** | Employer dashboard and candidate Interviews tab: "Join room" (active from start − 15 min), "Candidate is waiting"; applicant dashboard: "Check devices & join" / "Opens at 13:45" | Buttons appear only for allowed users and only for Marthire interviews; external platforms keep "Open link" |
| 12 | **Browser check** | Playwright (Chrome, `--use-fake-ui-for-media-stream --use-fake-device-for-media-stream`) against a LiveKit test project: candidate and panelist lobby → join → mute/camera → leave; moderator removes the panelist | The flow passes; headers checked on the room route |

Slices 1–3 come first. After that, 5, 7, 9, 10 and 11 can be built in parallel with 4 → 6 → 8.

## Configuration to add (`.env.example`, names only)

`LIVEKIT_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`, `INTERVIEW_ROOM_JOIN_EARLY_MINUTES=15`, `INTERVIEW_ROOM_JOIN_LATE_MINUTES=30`, `INTERVIEW_ROOM_EMPTY_TIMEOUT=600`.

Use a **separate LiveKit project for tests and staging**, with an EU observability region if the G4 reviewer requires it (the spike project stores agent traces in the US).

## Lessons carried over from the spike (SPIKE.md)

- Guard every async room button against double clicks and keep labels in sync with LiveKit's local state.
- Show a live input meter in the lobby and warn about a silent microphone before joining (the spike's empty captions were an OS-muted mic).
- On Windows dev machines, stop `artisan serve` and any Node process by process tree.

## Not in Phase 1

Consent and transcription (Phase 2), queue worker and usage metering (Phase 3), rubrics, kits and scorecards (Phase 4), the co-pilot tile and AI (Phase 5), MCP (Phase 6), recording (Phase 7). Real candidates should not use the room until gate G4 (data protection) is cleared.
