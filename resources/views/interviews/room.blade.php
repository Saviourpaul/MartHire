<x-app-layout>
    <x-slot name="title">{{ __('Interview room') }}</x-slot>
    <x-slot name="header">
        <h1 class="nw-heading">{{ $isCandidate ? __('Your interview') : __('Interview room') }}</h1>
        <p>{{ $job?->title }} · {{ $organizationName }}</p>
    </x-slot>

    @if ($closedMessage)
        <section class="nw-panel nw-form-stack" aria-labelledby="room-closed-heading">
            <header class="nw-panel-heading">
                <span class="nw-eyebrow">{{ __('Marthire Interview Room') }}</span>
                <h2 id="room-closed-heading" class="nw-heading">{{ $closedMessage }}</h2>
                <p>{{ __('The room is closed to you. If you think this is a mistake, contact :organization.', ['organization' => $organizationName]) }}</p>
            </header>
        </section>
    @elseif (! $isOpen && $hasClosed)
        <section class="nw-panel nw-form-stack" aria-labelledby="room-closed-heading">
            <header class="nw-panel-heading">
                <span class="nw-eyebrow">{{ __('Marthire Interview Room') }}</span>
                <h2 id="room-closed-heading" class="nw-heading">{{ __('The room for this interview has closed.') }}</h2>
                <p>{{ __('It closed :minutes minutes after the interview ended. If you need to talk again, contact :organization.', ['minutes' => (int) config('interviews.room.join_late_minutes', 30), 'organization' => $organizationName]) }}</p>
            </header>
        </section>
    @elseif (! $isOpen)
        @vite('resources/js/interview-room-wait.js', 'asset/marthire/build')
        <section class="nw-panel nw-form-stack" aria-labelledby="room-wait-heading"
            data-room-wait
            data-opens-at="{{ $opensAt->utc()->toIso8601String() }}"
            data-server-now="{{ $serverNow->toIso8601String() }}"
            data-timezone="{{ $timezone }}">
            <header class="nw-panel-heading">
                <span class="nw-eyebrow">{{ __('Marthire Interview Room') }}</span>
                <h2 id="room-wait-heading" class="nw-heading">
                    {{ $isCandidate
                        ? __('Your interview room opens at :time', ['time' => $opensAt->format('H:i')])
                        : __('The room opens at :time', ['time' => $opensAt->format('H:i')]) }}
                </h2>
                <p>{{ __('That is :minutes minutes before the interview (:timezone time).', ['minutes' => $earlyMinutes, 'timezone' => $timezone]) }}</p>
                <p class="nw-room-local-time" data-local-time hidden></p>
                <p class="nw-room-countdown" data-room-countdown role="status" aria-live="polite">{{ __('Keep this page open: it opens the room by itself when the time comes.') }}</p>
            </header>
            <dl class="nw-form-stack">
                <div><dt class="nw-label">{{ __('Role') }}</dt><dd>{{ $job?->title }}</dd></div>
                <div><dt class="nw-label">{{ __('When') }}</dt><dd>{{ $startsAt->format('l j F Y, H:i') }} – {{ $endsAt->format('H:i') }} ({{ $timezone }})</dd></div>
                <div><dt class="nw-label">{{ __('Where') }}</dt><dd>{{ __('Online, in a private room. Only the candidate and the interview panel can join.') }}</dd></div>
            </dl>
        </section>
    @else
        @vite('resources/js/interview-room.js', 'asset/marthire/build')

        <svg width="0" height="0" class="nw-room-sprite" aria-hidden="true" focusable="false">
            <symbol id="room-mic" viewBox="0 0 24 24"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M19 10v1a7 7 0 0 1-14 0v-1M12 18v4M8 22h8"/></symbol>
            <symbol id="room-mic-off" viewBox="0 0 24 24"><path d="M2 2l20 20M9 9v2a3 3 0 0 0 5.1 2.1M15 9.3V5a3 3 0 0 0-5.9-.6M17 16.9A7 7 0 0 1 5 11v-1M19 10v1c0 .8-.1 1.6-.4 2.3M12 18v4M8 22h8"/></symbol>
            <symbol id="room-cam" viewBox="0 0 24 24"><path d="M16 13l5.2 3.5a.5.5 0 0 0 .8-.4V7.9a.5.5 0 0 0-.8-.4L16 11"/><rect x="2" y="6" width="14" height="12" rx="2"/></symbol>
            <symbol id="room-cam-off" viewBox="0 0 24 24"><path d="M2 2l20 20M10.7 6H14a2 2 0 0 1 2 2v3.3l1 1 4.2-2.8a.5.5 0 0 1 .8.4v8.2M16 16a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2"/></symbol>
            <symbol id="room-screen" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4M9 10l3-3 3 3M12 7v6"/></symbol>
            <symbol id="room-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></symbol>
            <symbol id="room-leave" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
            <symbol id="room-video" viewBox="0 0 24 24"><path d="m22 8-6 4 6 4V8z"/><rect x="2" y="6" width="14" height="12" rx="2"/></symbol>
            <symbol id="room-lock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
            <symbol id="room-check" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
        </svg>

        <section class="nw-room" aria-label="{{ __('Interview room') }}"
            data-interview-room
            data-pass-url="{{ $passUrl }}"
            data-version="{{ $version }}"
            data-kind="{{ $kind?->value }}"
            data-display-name="{{ $displayName }}"
            data-chat-url="{{ $chatUrl }}"
            @if ($notesUrl) data-notes-url="{{ $notesUrl }}" @endif
            @if ($endUrl) data-can-moderate data-end-url="{{ $endUrl }}" data-remove-url="{{ $removeUrl }}" @endif
            data-ends-at="{{ $endsAt->toIso8601String() }}">

            {{-- Lobby: nothing asks for the camera or microphone until the person clicks. --}}
            <div class="nw-room-lobby" data-lobby>
                <div class="nw-room-lobby__media">
                    <div class="nw-room-preview" aria-label="{{ __('Your camera preview') }}">
                        <video data-preview muted playsinline autoplay hidden></video>
                        <div class="nw-room-avatar" data-preview-placeholder aria-hidden="true">{{ collect(explode(' ', $displayName))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</div>
                        <div class="nw-room-meter" data-meter role="meter" aria-label="{{ __('Microphone level') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" hidden>
                            <i></i><i></i><i></i><i></i><i></i>
                        </div>
                        <div class="nw-room-preview__controls">
                            <button type="button" class="nw-room-ctl nw-room-ctl--icon" data-lobby-toggle="mic" aria-pressed="false" aria-label="{{ __('Mute microphone') }}" disabled>
                                <svg class="nw-room-i" aria-hidden="true"><use href="#room-mic"/></svg>
                            </button>
                            <button type="button" class="nw-room-ctl nw-room-ctl--icon" data-lobby-toggle="cam" aria-pressed="false" aria-label="{{ __('Turn camera off') }}" disabled>
                                <svg class="nw-room-i" aria-hidden="true"><use href="#room-cam"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="button" class="nw-button nw-button--outline" data-action="devices">{{ __('Check camera and microphone') }}</button>

                    <div class="nw-room-devices" data-devices hidden>
                        <label class="nw-label">{{ __('Camera') }}<select class="nw-input" data-device="videoinput"></select></label>
                        <label class="nw-label">{{ __('Microphone') }}<select class="nw-input" data-device="audioinput"></select></label>
                        <label class="nw-label" data-speaker-field>{{ __('Speaker') }}<select class="nw-input" data-device="audiooutput"></select></label>
                    </div>

                    <ul class="nw-room-checks" data-checks aria-live="polite">
                        <li data-check="camera" hidden><svg class="nw-room-i" aria-hidden="true"><use href="#room-check"/></svg>{{ __('Camera allowed') }}</li>
                        <li data-check="microphone" hidden><svg class="nw-room-i" aria-hidden="true"><use href="#room-check"/></svg>{{ __('Microphone allowed') }}</li>
                        <li class="is-warning" data-check="silent" hidden>{{ __('We can\'t hear your microphone. Check that it isn\'t muted on your computer, or choose another microphone.') }}</li>
                    </ul>
                    <p class="nw-room-error" data-device-error role="alert" hidden></p>
                </div>

                <div class="nw-room-join">
                    <span class="nw-eyebrow">{{ __('Marthire Interview Room') }}</span>
                    <h2 class="nw-room-title">{{ __(':role interview', ['role' => $job?->title]) }}</h2>
                    <p class="nw-room-join__when">
                        {{ $startsAt->format('l j F') }} · {{ $startsAt->format('H:i') }}–{{ $endsAt->format('H:i') }} ({{ $timezone }})
                        @if ($panelNames->isNotEmpty())
                            <br>{{ __('with :names, :organization', ['names' => $panelNames->implode(', '), 'organization' => $organizationName]) }}
                        @endif
                    </p>

                    @if ($isCandidate)
                        <p class="nw-room-join__status">{{ __('Your interview room is open') }}</p>
                    @elseif ($kind === \App\Enums\InterviewParticipantKind::Moderator)
                        <p class="nw-room-join__status">{{ __('You are joining as a moderator. Everyone in the room will see that.') }}</p>
                    @endif

                    <button type="button" class="nw-button nw-button--primary nw-room-join__button" data-action="join">
                        <svg class="nw-room-i" aria-hidden="true"><use href="#room-video"/></svg>{{ __('Join interview') }}
                    </button>
                    <p class="nw-room-error" data-join-error role="alert" hidden></p>
                    <p class="nw-room-join__help">
                        {{ __('Having trouble?') }}
                        <button type="button" class="nw-room-link" data-action="join-audio">{{ __('Join with audio only') }}</button>
                    </p>
                </div>
            </div>

            {{-- The room, shown once connected. --}}
            <div class="nw-room-live" data-live hidden>
                <header class="nw-room-live__head">
                    <div class="nw-room-live__title">
                        <span class="nw-room-clock" data-clock aria-label="{{ __('Time since you joined') }}">00:00</span>
                        <span aria-hidden="true">|</span>
                        <b>{{ __('Interview at :organization for :role', ['organization' => $organizationName, 'role' => $job?->title]) }}</b>
                    </div>
                    <div class="nw-room-live__chips">
                        <span class="nw-room-chip" data-connection>{{ __('Connecting…') }}</span>
                        <span class="nw-room-chip"><svg class="nw-room-i" aria-hidden="true"><use href="#room-lock"/></svg>{{ __('Private room') }}</span>
                    </div>
                </header>

                <p class="nw-room-banner" data-ending-warning role="status" hidden>{{ __('The interview is scheduled to end in 5 minutes.') }}</p>
                <p class="nw-room-banner nw-room-banner--warn" data-reconnecting role="status" hidden>{{ __('Reconnecting… stay on this page.') }}</p>

                <div class="nw-room-live__body">
                    <div class="nw-room-stage">
                        <div class="nw-room-main" data-main aria-live="polite">
                            <p class="nw-room-empty" data-waiting>{{ $isCandidate ? __('Waiting for the interview panel to join…') : __('Waiting for the candidate to join…') }}</p>
                        </div>
                        <div class="nw-room-strip" data-strip aria-label="{{ __('Everyone else in the room') }}"></div>

                        <div class="nw-room-controls" aria-label="{{ __('Call controls') }}">
                            <button type="button" class="nw-room-ctl nw-room-ctl--icon" data-room-toggle="mic" aria-pressed="false" aria-label="{{ __('Mute microphone') }}">
                                <svg class="nw-room-i" aria-hidden="true"><use href="#room-mic"/></svg>
                            </button>
                            <button type="button" class="nw-room-ctl nw-room-ctl--icon" data-room-toggle="cam" aria-pressed="false" aria-label="{{ __('Turn camera off') }}">
                                <svg class="nw-room-i" aria-hidden="true"><use href="#room-cam"/></svg>
                            </button>
                            <button type="button" class="nw-room-ctl nw-room-ctl--icon" data-room-toggle="screen" aria-pressed="false" aria-label="{{ __('Share screen') }}">
                                <svg class="nw-room-i" aria-hidden="true"><use href="#room-screen"/></svg>
                            </button>
                            @unless ($isCandidate)
                                <button type="button" class="nw-room-ctl" data-open-panel="people" aria-label="{{ __('People in the room') }}">
                                    <svg class="nw-room-i" aria-hidden="true"><use href="#room-users"/></svg><span>{{ __('People') }}</span><span class="nw-room-count" data-people-count>1</span>
                                </button>
                            @endunless
                            <span class="nw-room-controls__sep" aria-hidden="true"></span>
                            @if ($endUrl)
                                <button type="button" class="nw-room-ctl nw-room-ctl--end" data-action="end">{{ __('End the interview') }}</button>
                            @endif
                            <button type="button" class="nw-room-ctl nw-room-ctl--leave" data-action="leave">
                                <svg class="nw-room-i" aria-hidden="true"><use href="#room-leave"/></svg>{{ $isCandidate ? __('Leave the interview') : __('Leave') }}
                            </button>
                        </div>
                    </div>

                    <aside class="nw-room-panel" aria-label="{{ __('Interview details') }}">
                        <div class="nw-room-tabs" role="tablist">
                            @unless ($isCandidate)
                                <button type="button" role="tab" id="room-tab-people" aria-controls="room-pane-people" aria-selected="true" data-panel-tab="people">{{ __('People') }}</button>
                            @endunless
                            <button type="button" role="tab" id="room-tab-chat" aria-controls="room-pane-chat" aria-selected="false" data-panel-tab="chat">{{ __('Chat') }}<span class="nw-room-count" data-chat-unread hidden><span class="sr-only">{{ __('New messages:') }}</span> <span data-chat-unread-count>0</span></span></button>
                            @if ($notesUrl)
                                <button type="button" role="tab" id="room-tab-notes" aria-controls="room-pane-notes" aria-selected="false" data-panel-tab="notes">{{ __('Notes') }}</button>
                            @endif
                            <button type="button" role="tab" id="room-tab-details" aria-controls="room-pane-details" aria-selected="{{ $isCandidate ? 'true' : 'false' }}" data-panel-tab="details">{{ __('Details') }}</button>
                        </div>
                        @unless ($isCandidate)
                            <div class="nw-room-pane" id="room-pane-people" role="tabpanel" aria-labelledby="room-tab-people" data-panel="people">
                                <ul class="nw-room-people" data-people aria-label="{{ __('People in this interview') }}"></ul>
                                <p class="nw-room-note">{{ __('Only named panelists, the candidate and owners or HR managers (as moderators) can enter.') }}</p>
                            </div>
                        @endunless
                        <div class="nw-room-pane nw-room-chat" id="room-pane-chat" role="tabpanel" aria-labelledby="room-tab-chat" data-panel="chat" hidden>
                            <p class="nw-room-note">{{ __('Everyone in the room can see the chat, and it is saved with the interview.') }}</p>
                            <ol class="nw-room-chat__log" data-chat-log aria-live="polite" aria-label="{{ __('Chat messages') }}"></ol>
                            <form class="nw-room-chat__form" data-chat-form novalidate>
                                <label class="sr-only" for="room-chat-input">{{ __('Message everyone') }}</label>
                                <input class="nw-room-input" id="room-chat-input" data-chat-input type="text" maxlength="1000" autocomplete="off" placeholder="{{ __('Message everyone…') }}">
                                <button type="submit" class="nw-room-ctl" data-chat-send>{{ __('Send') }}</button>
                            </form>
                            <p class="nw-room-error" data-chat-error role="alert" hidden></p>
                        </div>
                        @if ($notesUrl)
                            <div class="nw-room-pane" id="room-pane-notes" role="tabpanel" aria-labelledby="room-tab-notes" data-panel="notes" hidden>
                                <label class="nw-room-note" for="room-notes-input">{{ __('Only you can see your notes. The candidate never does.') }}</label>
                                <textarea class="nw-room-input nw-room-notes" id="room-notes-input" data-notes-input maxlength="20000" rows="10"></textarea>
                                <p class="nw-room-note" data-notes-status aria-live="polite"></p>
                            </div>
                        @endif
                        <div class="nw-room-pane" id="room-pane-details" role="tabpanel" aria-labelledby="room-tab-details" data-panel="details" @unless ($isCandidate) hidden @endunless>
                            <dl class="nw-room-details">
                                <dt>{{ __('Role') }}</dt><dd>{{ $job?->title }}</dd>
                                <dt>{{ __('Time') }}</dt><dd>{{ $startsAt->format('H:i') }}–{{ $endsAt->format('H:i') }} {{ $timezone }}</dd>
                                @if ($panelNames->isNotEmpty())<dt>{{ __('Panel') }}</dt><dd>{{ $panelNames->implode(', ') }}</dd>@endif
                            </dl>
                        </div>
                        <p class="nw-room-panel__foot">{{ __(':organization runs this interview and chooses the questions. Marthire provides the video room.', ['organization' => $organizationName]) }}</p>
                    </aside>
                </div>
            </div>

            @if ($endUrl)
                <dialog class="nw-room-dialog" data-end-dialog aria-labelledby="room-end-title">
                    <h2 id="room-end-title" class="nw-room-title">{{ __('End the interview for everyone?') }}</h2>
                    <p>{{ __('Everyone, including the candidate, is disconnected and nobody can rejoin this interview. This cannot be undone.') }}</p>
                    <p class="nw-room-error" data-end-error role="alert" hidden></p>
                    <div class="nw-room-dialog__actions">
                        <button type="button" class="nw-button nw-button--outline" data-end-cancel>{{ __('Keep the interview going') }}</button>
                        <button type="button" class="nw-button nw-room-danger" data-end-confirm>{{ __('End the interview') }}</button>
                    </div>
                </dialog>
            @endif

            <div class="nw-room-ended" data-ended hidden>
                <h2 class="nw-room-title">{{ __('The interview has ended') }}</h2>
                <p>{{ __('The room is closed. Thank you for taking part.') }}</p>
            </div>

            <div class="nw-room-left" data-left hidden>
                <h2 class="nw-room-title">{{ __('You left the interview') }}</h2>
                <p>{{ __('The interview continues for everyone else. You can rejoin while the room is open.') }}</p>
                <button type="button" class="nw-button nw-button--primary" data-action="rejoin">{{ __('Rejoin') }}</button>
            </div>
        </section>
    @endif
</x-app-layout>
