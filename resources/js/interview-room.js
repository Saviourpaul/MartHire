// Marthire Interview Room: lobby (device check) and the live room.
// Loaded only on the room pages. Phase 1 has no transcription, co-pilot or AI.
import {
    ConnectionState,
    createLocalAudioTrack,
    createLocalVideoTrack,
    DisconnectReason,
    Room,
    RoomEvent,
    Track,
} from 'livekit-client';

const root = document.querySelector('[data-interview-room]');

if (root) {
    startRoom(root);
}

function startRoom(root) {
    const $ = (selector) => root.querySelector(selector);
    const $$ = (selector) => [...root.querySelectorAll(selector)];
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const config = {
        passUrl: root.dataset.passUrl,
        version: Number(root.dataset.version),
        kind: root.dataset.kind,
        name: root.dataset.displayName,
        endsAt: new Date(root.dataset.endsAt),
        chatUrl: root.dataset.chatUrl,
        notesUrl: root.dataset.notesUrl || null,
        endUrl: root.dataset.endUrl || null,
        removeUrl: root.dataset.removeUrl || null,
    };
    const isCandidate = config.kind === 'candidate';
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const room = new Room({ adaptiveStream: true, dynacast: true });
    const lobby = { video: null, audio: null, meter: null };
    let me = null;
    let joinedAudioOnly = false;
    let joinedAt = null;
    let endingWarned = false;

    // ---------- helpers ----------

    const show = (element, visible = true) => { if (element) element.hidden = !visible; };
    const initials = (name) => (name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((word) => word[0].toUpperCase()).join('') || '?';
    const ROLES = { c: 'Candidate', p: 'Panel', m: 'Moderator' };
    const roleOf = (participant) => {
        const attributes = participant.attributes || {};
        if (attributes.kind === 'panelist' && attributes.role) return attributes.role.charAt(0).toUpperCase() + attributes.role.slice(1);
        if (attributes.kind === 'moderator') return 'Moderator';
        if (attributes.kind === 'candidate') return 'Candidate';
        return ROLES[participant.identity.split('_')[0]] || 'Guest';
    };
    const isCandidateIdentity = (identity) => identity.startsWith('c_');

    function setError(selector, message) {
        const element = $(selector);
        element.textContent = message || '';
        show(element, Boolean(message));
    }

    function setIcon(button, symbol) {
        button.querySelector('use')?.setAttribute('href', `#room-${symbol}`);
    }

    // Runs an async action with its button disabled, so a double click cannot fire it twice.
    function action(button, run) {
        if (!button) return;
        button.addEventListener('click', async () => {
            if (button.getAttribute('aria-busy') === 'true') return;
            button.setAttribute('aria-busy', 'true');
            button.disabled = true;
            try {
                await run();
            } finally {
                button.removeAttribute('aria-busy');
                button.disabled = false;
                syncButtons();
            }
        });
    }

    // ---------- lobby ----------

    async function checkDevices() {
        setError('[data-device-error]', '');
        try {
            lobby.audio ??= await createLocalAudioTrack({ echoCancellation: true, noiseSuppression: true });
            show($('[data-check="microphone"]'));
            startMeter(lobby.audio.mediaStreamTrack);
        } catch (error) {
            setError('[data-device-error]', deviceMessage(error, 'microphone'));
        }
        try {
            lobby.video ??= await createLocalVideoTrack({ resolution: { width: 1280, height: 720 } });
            lobby.video.attach($('[data-preview]'));
            show($('[data-preview]'));
            show($('[data-preview-placeholder]'), false);
            show($('[data-check="camera"]'));
        } catch (error) {
            if (!$('[data-device-error]').textContent) setError('[data-device-error]', deviceMessage(error, 'camera'));
        }
        await fillDeviceLists();
        $$('[data-lobby-toggle]').forEach((button) => { button.disabled = false; });
        syncLobbyToggles();
    }

    function deviceMessage(error, what) {
        if (error?.name === 'NotAllowedError') {
            return `Your browser blocked the ${what}. Allow it in the address bar's site settings, then click "Check camera and microphone" again. You can still join and listen.`;
        }
        if (error?.name === 'NotFoundError') return `No ${what} was found. You can still join.`;
        return `We couldn't start your ${what}. You can still join.`;
    }

    async function fillDeviceLists() {
        for (const select of $$('[data-device]')) {
            const kind = select.dataset.device;
            const devices = await Room.getLocalDevices(kind, false).catch(() => []);
            select.replaceChildren(...devices.map((device, index) => new Option(device.label || `${kind} ${index + 1}`, device.deviceId)));
            const active = kind === 'videoinput' ? lobby.video : kind === 'audioinput' ? lobby.audio : null;
            const current = active?.mediaStreamTrack?.getSettings?.().deviceId;
            if (current) select.value = current;
        }
        // Speaker choice needs setSinkId (not in every browser).
        show($('[data-speaker-field]'), typeof HTMLMediaElement.prototype.setSinkId === 'function' && $('[data-device="audiooutput"]').options.length > 0);
        show($('[data-devices]'));
    }

    $$('[data-device]').forEach((select) => select.addEventListener('change', async () => {
        const deviceId = select.value;
        if (select.dataset.device === 'videoinput' && lobby.video) await lobby.video.restartTrack({ deviceId });
        if (select.dataset.device === 'audioinput' && lobby.audio) {
            await lobby.audio.restartTrack({ deviceId });
            startMeter(lobby.audio.mediaStreamTrack);
        }
        if (select.dataset.device === 'audiooutput') await room.switchActiveDevice('audiooutput', deviceId).catch(() => {});
    }));

    // Microphone level, and a warning when the microphone stays silent.
    function startMeter(track) {
        lobby.meter?.stop();
        const context = new AudioContext();
        // Created after an await, outside the click: Chrome starts it suspended,
        // which reads as silence. Resume it explicitly.
        context.resume().catch(() => {});
        const analyser = context.createAnalyser();
        analyser.fftSize = 512;
        context.createMediaStreamSource(new MediaStream([track])).connect(analyser);
        const samples = new Uint8Array(analyser.fftSize);
        const bars = $$('[data-meter] i');
        const meter = $('[data-meter]');
        show(meter);
        let silentSince = performance.now();
        let frame = null;
        const tick = () => {
            analyser.getByteTimeDomainData(samples);
            let peak = 0;
            for (const sample of samples) peak = Math.max(peak, Math.abs(sample - 128));
            const level = Math.min(100, Math.round((peak / 128) * 160));
            meter.setAttribute('aria-valuenow', String(level));
            bars.forEach((bar, index) => bar.classList.toggle('is-on', level > (index + 1) * 14));
            if (level > 4 || lobby.audio?.isMuted) silentSince = performance.now();
            show($('[data-check="silent"]'), performance.now() - silentSince > 5000);
            frame = requestAnimationFrame(tick);
        };
        tick();
        lobby.meter = { stop: () => { cancelAnimationFrame(frame); context.close(); show($('[data-check="silent"]'), false); } };
    }

    function syncLobbyToggles() {
        const mic = $('[data-lobby-toggle="mic"]');
        const cam = $('[data-lobby-toggle="cam"]');
        const micOff = !lobby.audio || lobby.audio.isMuted;
        const camOff = !lobby.video || lobby.video.isMuted;
        mic.setAttribute('aria-pressed', String(micOff));
        mic.setAttribute('aria-label', micOff ? 'Unmute microphone' : 'Mute microphone');
        setIcon(mic, micOff ? 'mic-off' : 'mic');
        cam.setAttribute('aria-pressed', String(camOff));
        cam.setAttribute('aria-label', camOff ? 'Turn camera on' : 'Turn camera off');
        setIcon(cam, camOff ? 'cam-off' : 'cam');
        show($('[data-preview]'), Boolean(lobby.video) && !camOff);
        show($('[data-preview-placeholder]'), !lobby.video || camOff);
    }

    action($('[data-lobby-toggle="mic"]'), async () => {
        if (!lobby.audio) return;
        lobby.audio.isMuted ? await lobby.audio.unmute() : await lobby.audio.mute();
        syncLobbyToggles();
    });
    action($('[data-lobby-toggle="cam"]'), async () => {
        if (!lobby.video) return;
        lobby.video.isMuted ? await lobby.video.unmute() : await lobby.video.mute();
        syncLobbyToggles();
    });
    action($('[data-action="devices"]'), checkDevices);

    // ---------- joining ----------

    async function requestPass() {
        const response = await fetch(config.passUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ version: config.version }),
            credentials: 'same-origin',
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) {
            const fallback = {
                402: 'This organization\'s plan no longer includes the interview room.',
                403: 'You are not on this interview\'s panel.',
                409: 'The room is not open right now.',
                410: 'This interview was changed or cancelled. Use the link in your latest invitation.',
                429: 'Too many attempts. Wait a minute, then try again.',
            }[response.status];
            throw new Error(body.message || fallback || 'We couldn\'t open the room. Try again.');
        }
        return body;
    }

    async function join({ audioOnly }) {
        setError('[data-join-error]', '');
        const pass = await requestPass();
        me = { identity: pass.identity };
        joinedAudioOnly = audioOnly;
        try {
            await room.connect(pass.url, pass.token);
        } catch {
            throw new Error('We couldn\'t connect to the video service. Check your connection and try again.');
        }
        lobby.meter?.stop();
        if (lobby.audio) await room.localParticipant.publishTrack(lobby.audio, { source: Track.Source.Microphone });
        else await room.localParticipant.setMicrophoneEnabled(true).catch(() => {});
        if (!audioOnly) {
            if (lobby.video) await room.localParticipant.publishTrack(lobby.video, { source: Track.Source.Camera });
            else await room.localParticipant.setCameraEnabled(true).catch(() => {});
        } else {
            lobby.video?.stop();
            lobby.video = null;
        }
        joinedAt = Date.now();
        show($('[data-lobby]'), false);
        show($('[data-left]'), false);
        show($('[data-live]'));
        loadChat();
        loadNotes();
        for (const participant of room.remoteParticipants.values()) tileFor(participant);
        renderLocalTile();
        renderPeople();
        syncButtons();
    }

    const joinWith = (audioOnly) => async () => {
        try {
            await join({ audioOnly });
        } catch (error) {
            setError('[data-join-error]', error.message);
            if (room.state !== ConnectionState.Disconnected) await room.disconnect();
        }
    };
    action($('[data-action="join"]'), joinWith(false));
    action($('[data-action="join-audio"]'), joinWith(true));
    action($('[data-action="rejoin"]'), async () => {
        try {
            await join({ audioOnly: joinedAudioOnly });
        } catch (error) {
            show($('[data-left]'), false);
            show($('[data-lobby]'));
            setError('[data-join-error]', error.message);
        }
    });

    // ---------- the live room ----------

    function tileFor(participant) {
        let tile = root.querySelector(`[data-identity="${CSS.escape(participant.identity)}"]`);
        if (!tile) {
            tile = document.createElement('div');
            tile.className = 'nw-room-tile';
            tile.dataset.identity = participant.identity;
            const face = document.createElement('div');
            face.className = 'nw-room-avatar';
            face.setAttribute('aria-hidden', 'true');
            face.textContent = initials(participant === room.localParticipant ? config.name : participant.name);
            const tag = document.createElement('span');
            tag.className = 'nw-room-tile__name';
            tag.textContent = participant === room.localParticipant ? 'You' : (participant.name || 'Guest');
            tile.append(face, tag);
        }
        layout(tile);
        return tile;
    }

    function renderLocalTile() {
        const tile = tileFor(room.localParticipant);
        tile.querySelector('video')?.remove();
        const camera = room.localParticipant.getTrackPublication(Track.Source.Camera)?.track;
        if (camera && !camera.isMuted) {
            const video = camera.attach();
            video.muted = true;
            tile.prepend(video);
        }
    }

    // The panel watches the candidate; the candidate watches the panel. Everyone else goes to the strip.
    function layout(extra) {
        const tiles = $$('.nw-room-tile[data-identity]');
        if (extra && !tiles.includes(extra)) tiles.push(extra);
        const others = tiles.filter((tile) => tile.dataset.identity !== me?.identity);
        const wanted = (tile) => isCandidateIdentity(tile.dataset.identity) !== isCandidate;
        const main = others.find(wanted) || others[0] || tiles.find((tile) => tile.dataset.identity === me?.identity);
        for (const tile of tiles) (tile === main ? $('[data-main]') : $('[data-strip]')).append(tile);
        show($('[data-waiting]'), others.length === 0);
        if (others.length === 0) $('[data-main]').prepend($('[data-waiting]'));
    }

    function renderPeople() {
        const list = $('[data-people]');
        const everyone = [room.localParticipant, ...room.remoteParticipants.values()];
        const count = $('[data-people-count]');
        if (count) count.textContent = String(everyone.length);
        if (!list) return;
        list.replaceChildren(...everyone.map((participant) => {
            const item = document.createElement('li');
            const avatar = document.createElement('span');
            avatar.className = 'nw-room-avatar nw-room-avatar--small';
            avatar.setAttribute('aria-hidden', 'true');
            const isMe = participant === room.localParticipant;
            avatar.textContent = initials(isMe ? config.name : participant.name);
            const who = document.createElement('span');
            who.textContent = isMe ? `${config.name} (you)` : (participant.name || 'Guest');
            const small = document.createElement('small');
            const states = [isMe ? roleOf({ identity: me?.identity || '', attributes: participant.attributes }) : roleOf(participant)];
            if (!participant.isMicrophoneEnabled) states.push('muted');
            if (participant.isCameraEnabled) states.push('camera on');
            small.textContent = states.join(' · ');
            who.append(small);
            item.append(avatar, who);
            // Hosts and moderators may remove anyone else (the server checks again).
            if (config.removeUrl && !isMe) {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'nw-room-link nw-room-remove';
                remove.textContent = 'Remove';
                remove.setAttribute('aria-label', `Remove ${participant.name || 'this person'} from the interview`);
                remove.addEventListener('click', () => removeParticipant(participant, remove));
                item.append(remove);
            }
            return item;
        }));
    }

    function syncButtons() {
        const connected = room.state === ConnectionState.Connected;
        const local = room.localParticipant;
        const toggles = {
            mic: { on: connected && local.isMicrophoneEnabled, onLabel: 'Mute microphone', offLabel: 'Unmute microphone', onIcon: 'mic', offIcon: 'mic-off' },
            cam: { on: connected && local.isCameraEnabled, onLabel: 'Turn camera off', offLabel: 'Turn camera on', onIcon: 'cam', offIcon: 'cam-off' },
            screen: { on: connected && local.isScreenShareEnabled, onLabel: 'Stop sharing', offLabel: 'Share screen', onIcon: 'screen', offIcon: 'screen' },
        };
        for (const [name, state] of Object.entries(toggles)) {
            const button = $(`[data-room-toggle="${name}"]`);
            if (!button || button.getAttribute('aria-busy') === 'true') continue;
            button.disabled = !connected;
            // aria-pressed means "muted / off" for mic and camera, "sharing" for screen.
            button.setAttribute('aria-pressed', String(name === 'screen' ? state.on : !state.on));
            button.setAttribute('aria-label', state.on ? state.onLabel : state.offLabel);
            setIcon(button, state.on ? state.onIcon : state.offIcon);
        }
    }

    action($('[data-room-toggle="mic"]'), () => room.localParticipant.setMicrophoneEnabled(!room.localParticipant.isMicrophoneEnabled));
    action($('[data-room-toggle="cam"]'), async () => {
        await room.localParticipant.setCameraEnabled(!room.localParticipant.isCameraEnabled);
        renderLocalTile();
    });
    action($('[data-room-toggle="screen"]'), async () => {
        try {
            await room.localParticipant.setScreenShareEnabled(!room.localParticipant.isScreenShareEnabled);
        } catch {
            // The person closed the browser's share picker; nothing to do.
        }
    });
    action($('[data-action="leave"]'), () => room.disconnect());

    // ---------- moderation (host and moderators only; the server decides) ----------

    async function removeParticipant(participant, button) {
        const name = participant.name || 'this person';
        if (!window.confirm(`Remove ${name} from the interview? They will not be able to rejoin.`)) return;
        button.disabled = true;
        try {
            const response = await jsonRequest(config.removeUrl, 'POST', { identity: participant.identity });
            if (!response.ok) {
                window.alert(await errorText(response, `${name} could not be removed. Try again.`));
                button.disabled = false;
            }
        } catch {
            window.alert(`${name} could not be removed. Check your connection and try again.`);
            button.disabled = false;
        }
    }

    const endDialog = $('[data-end-dialog]');
    $('[data-action="end"]')?.addEventListener('click', () => {
        setError('[data-end-error]', '');
        endDialog.showModal();
    });
    $('[data-end-cancel]')?.addEventListener('click', () => endDialog.close());
    action($('[data-end-confirm]'), async () => {
        setError('[data-end-error]', '');
        try {
            const response = await jsonRequest(config.endUrl, 'POST', {});
            if (!response.ok) {
                setError('[data-end-error]', await errorText(response, 'The interview could not be ended. Try again.'));
                return;
            }
            endDialog.close();
            endedByHost = true;
            await room.disconnect();
            showEnded();
        } catch {
            setError('[data-end-error]', 'The interview could not be ended. Check your connection and try again.');
        }
    });

    let endedByHost = false;
    function showEnded() {
        show($('[data-live]'), false);
        show($('[data-left]'), false);
        show($('[data-lobby]'), false);
        show($('[data-ended]'));
    }

    // Side panel tabs.
    $$('[data-panel-tab]').forEach((tab) => tab.addEventListener('click', () => openPanel(tab.dataset.panelTab)));
    $$('[data-open-panel]').forEach((button) => button.addEventListener('click', () => openPanel(button.dataset.openPanel)));
    function openPanel(name) {
        $$('[data-panel-tab]').forEach((tab) => tab.setAttribute('aria-selected', String(tab.dataset.panelTab === name)));
        $$('[data-panel]').forEach((pane) => show(pane, pane.dataset.panel === name));
        if (name === 'chat') setUnread(0);
    }

    // ---------- chat ----------
    // Laravel checks, saves and broadcasts every line; browsers cannot publish
    // data. So only server-sent data (no participant) on our topic is chat, and
    // every value is treated as untrusted text: never HTML.

    const CHAT_TOPIC = 'marthire.chat';
    const CHAT_MAX = 1000;
    const shownMessages = new Set();
    const myMessages = new Set();
    let unread = 0;

    function jsonRequest(url, method, body, keepalive = false) {
        return fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body === undefined ? undefined : JSON.stringify(body),
            credentials: 'same-origin',
            keepalive,
        });
    }

    async function errorText(response, fallback) {
        const body = await response.json().catch(() => ({}));
        if (response.status === 422) return Object.values(body.errors || {})[0]?.[0] || fallback;
        if (response.status === 429) return 'You are sending messages too quickly. Wait a moment.';
        return body.message || fallback;
    }

    function isMessage(value) {
        return value && typeof value.id === 'string' && typeof value.name === 'string' && typeof value.kind === 'string'
            && typeof value.body === 'string' && typeof value.sent_at === 'string' && value.body.length <= CHAT_MAX;
    }

    function setUnread(count) {
        unread = count;
        const badge = $('[data-chat-unread]');
        if (!badge) return;
        $('[data-chat-unread-count]').textContent = String(count);
        show(badge, count > 0);
    }

    function renderMessage(message, mine) {
        if (!isMessage(message) || shownMessages.has(message.id)) return;
        shownMessages.add(message.id);
        const item = document.createElement('li');
        item.className = 'nw-room-chat__msg' + (mine ? ' is-mine' : '');
        const who = document.createElement('div');
        who.className = 'nw-room-chat__who';
        const name = document.createElement('b');
        name.textContent = mine ? 'You' : message.name;
        const time = document.createElement('time');
        const sentAt = new Date(message.sent_at);
        if (!Number.isNaN(sentAt.getTime())) {
            time.dateTime = sentAt.toISOString();
            time.textContent = sentAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }
        who.append(name, time);
        const text = document.createElement('p');
        text.textContent = message.body;
        item.append(who, text);
        const log = $('[data-chat-log]');
        log.append(item);
        log.scrollTop = log.scrollHeight;
        const chatOpen = $('[data-panel-tab="chat"]')?.getAttribute('aria-selected') === 'true';
        if (!mine && !chatOpen) setUnread(unread + 1);
    }

    async function loadChat() {
        const url = new URL(config.chatUrl, window.location.origin);
        url.searchParams.set('version', String(config.version));
        const response = await jsonRequest(url, 'GET').catch(() => null);
        if (!response?.ok) return;
        const body = await response.json().catch(() => ({}));
        for (const message of body.messages || []) {
            if (message.mine) myMessages.add(message.id);
            renderMessage(message, message.mine === true);
        }
    }

    $('[data-chat-form]')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = $('[data-chat-input]');
        const send = $('[data-chat-send]');
        const body = input.value.trim();
        if (!body || send.disabled) return;
        if (body.length > CHAT_MAX) {
            setError('[data-chat-error]', `Messages can be up to ${CHAT_MAX} characters.`);
            return;
        }
        setError('[data-chat-error]', '');
        send.disabled = true;
        try {
            const response = await jsonRequest(config.chatUrl, 'POST', { version: config.version, body });
            if (!response.ok) {
                setError('[data-chat-error]', await errorText(response, 'Your message was not sent. Try again.'));
                return;
            }
            const { message } = await response.json();
            myMessages.add(message.id);
            renderMessage(message, true);
            input.value = '';
        } catch {
            setError('[data-chat-error]', 'Your message was not sent. Check your connection and try again.');
        } finally {
            send.disabled = false;
            input.focus();
        }
    });

    // ---------- private notes (panel only) ----------

    let notesLoaded = false;
    let notesTimer = null;
    let notesSaved = '';

    async function loadNotes() {
        if (!config.notesUrl || notesLoaded) return;
        const response = await jsonRequest(config.notesUrl, 'GET').catch(() => null);
        if (!response?.ok) {
            // Never autosave over notes we could not read.
            $('[data-notes-status]').textContent = 'Your notes could not be loaded. Reload the page before writing notes.';
            return;
        }
        const { note } = await response.json().catch(() => ({}));
        notesSaved = typeof note?.body === 'string' ? note.body : '';
        $('[data-notes-input]').value = notesSaved;
        notesLoaded = true;
    }

    // On page close the save must outlive the page; browsers cap such requests at 64 KB.
    async function saveNotes(event) {
        const closing = event?.type === 'pagehide';
        clearTimeout(notesTimer);
        const input = $('[data-notes-input]');
        if (!config.notesUrl || !notesLoaded || input.value === notesSaved) return;
        const body = input.value;
        const status = $('[data-notes-status]');
        status.textContent = 'Saving…';
        try {
            const response = await jsonRequest(config.notesUrl, 'PUT', { body }, closing && new Blob([body]).size < 60000);
            if (!response.ok) {
                status.textContent = await errorText(response, 'Your notes were not saved. Keep this page open and try again.');
                return;
            }
            notesSaved = body;
            status.textContent = 'Saved';
        } catch {
            status.textContent = 'Your notes were not saved. Check your connection.';
        }
    }

    $('[data-notes-input]')?.addEventListener('input', () => {
        clearTimeout(notesTimer);
        $('[data-notes-status]').textContent = 'Not saved yet';
        notesTimer = setTimeout(() => saveNotes(), 2000);
    });
    $('[data-notes-input]')?.addEventListener('blur', () => saveNotes());
    window.addEventListener('pagehide', saveNotes);

    // Clock since joining, and a warning five minutes before the scheduled end.
    setInterval(() => {
        if (!joinedAt) return;
        const seconds = Math.floor((Date.now() - joinedAt) / 1000);
        $('[data-clock]').textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        if (!endingWarned && config.endsAt - Date.now() <= 5 * 60 * 1000 && config.endsAt > Date.now()) {
            endingWarned = true;
            show($('[data-ending-warning]'));
            setTimeout(() => show($('[data-ending-warning]'), false), 60 * 1000);
        }
    }, 1000);

    const connectionLabel = {
        [ConnectionState.Connecting]: 'Connecting…',
        [ConnectionState.Connected]: 'Connected',
        [ConnectionState.Reconnecting]: 'Reconnecting…',
        [ConnectionState.SignalReconnecting]: 'Reconnecting…',
        [ConnectionState.Disconnected]: 'Disconnected',
    };

    room
        .on(RoomEvent.ConnectionStateChanged, (state) => {
            $('[data-connection]').textContent = connectionLabel[state] || state;
            show($('[data-reconnecting]'), state === ConnectionState.Reconnecting || state === ConnectionState.SignalReconnecting);
            syncButtons();
        })
        .on(RoomEvent.ParticipantConnected, (participant) => { tileFor(participant); renderPeople(); })
        .on(RoomEvent.ParticipantDisconnected, (participant) => {
            root.querySelector(`[data-identity="${CSS.escape(participant.identity)}"]`)?.remove();
            layout();
            renderPeople();
        })
        .on(RoomEvent.TrackSubscribed, (track, _publication, participant) => {
            const element = track.attach();
            if (track.kind === Track.Kind.Video) {
                const tile = tileFor(participant);
                tile.querySelector('video')?.remove();
                tile.prepend(element);
            } else {
                element.hidden = true;
                root.append(element);
            }
        })
        .on(RoomEvent.TrackUnsubscribed, (track) => track.detach().forEach((element) => element.remove()))
        .on(RoomEvent.TrackMuted, () => { renderPeople(); syncButtons(); })
        .on(RoomEvent.TrackUnmuted, () => { renderPeople(); syncButtons(); })
        .on(RoomEvent.LocalTrackPublished, () => { renderLocalTile(); syncButtons(); })
        .on(RoomEvent.LocalTrackUnpublished, () => { renderLocalTile(); syncButtons(); })
        .on(RoomEvent.ActiveSpeakersChanged, (speakers) => {
            const speaking = new Set(speakers.map((participant) => participant.identity));
            $$('.nw-room-tile').forEach((tile) => tile.classList.toggle('is-speaking', !reducedMotion && speaking.has(tile.dataset.identity)));
        })
        .on(RoomEvent.DataReceived, (payload, participant, _kind, topic, _encryption, participantIdentity) => {
            // Only the server may send chat (browsers hold no publish-data right).
            if (participant || participantIdentity || topic !== CHAT_TOPIC || payload.byteLength > 8192) return;
            try {
                const message = JSON.parse(new TextDecoder().decode(payload));
                renderMessage(message, myMessages.has(message?.id));
            } catch {
                // Not a chat line we understand: ignore it.
            }
        })
        .on(RoomEvent.Reconnected, () => loadChat())
        .on(RoomEvent.Disconnected, (reason) => {
            saveNotes();
            // A join that never connected is cleaned up quietly: the lobby shows the error.
            const wasInRoom = joinedAt !== null;
            joinedAt = null;
            if (!wasInRoom) {
                syncButtons();
                return;
            }
            $('[data-main]').replaceChildren($('[data-waiting]'));
            $('[data-strip]').replaceChildren();
            lobby.audio = null;
            lobby.video = null;
            syncButtons();
            if (endedByHost || reason === DisconnectReason.ROOM_DELETED) {
                showEnded();
                return;
            }
            show($('[data-live]'), false);
            if (reason === DisconnectReason.PARTICIPANT_REMOVED) {
                // No rejoin: the server refuses a new pass anyway.
                $('[data-left] .nw-room-title').textContent = 'You were removed from the interview';
                $('[data-left] p').textContent = 'The host removed you from this interview. If you think this is a mistake, contact the organization.';
                show($('[data-action="rejoin"]'), false);
            }
            show($('[data-left]'));
        });

    syncButtons();
    // Loaded at page start, so notes work even if the video cannot connect.
    loadNotes();
    window.addEventListener('beforeunload', () => { if (room.state !== ConnectionState.Disconnected) room.disconnect(); });
}
