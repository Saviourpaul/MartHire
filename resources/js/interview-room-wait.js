// Marthire Interview Room: the "room opens at" page. Counts down using the
// server's clock (a wrong device clock does not matter) and reloads the page
// when the room opens, so nobody has to come back and refresh by hand.
const wait = document.querySelector('[data-room-wait]');

if (wait) {
    const opensAt = Date.parse(wait.dataset.opensAt);
    const offset = Date.parse(wait.dataset.serverNow) - Date.now();
    const serverNow = () => Date.now() + offset;
    const countdown = wait.querySelector('[data-room-countdown]');
    const retryKey = `nw-room-wait:${location.pathname}`;
    let opening = false;

    // Show the opening time in the viewer's own timezone when it differs.
    const local = wait.querySelector('[data-local-time]');
    try {
        const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (local && zone && zone !== wait.dataset.timezone) {
            const when = new Intl.DateTimeFormat(undefined, { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(opensAt);
            local.textContent = `In your time (${zone}) the room opens ${when}.`;
            local.hidden = false;
        }
    } catch {
        // No Intl support: the interview's own timezone is still shown.
    }

    const plural = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;
    function describe(ms) {
        const minutes = Math.ceil(ms / 60000);
        if (ms < 60000) return 'The room opens in less than a minute.';
        if (minutes < 60) return `The room opens in ${plural(minutes, 'minute')}.`;
        const hours = Math.floor(minutes / 60);
        return `The room opens in ${plural(hours, 'hour')} ${plural(minutes % 60, 'minute')}.`;
    }

    function open() {
        opening = true;
        // Guard against a reload loop if the server still says "not yet":
        // wait a little longer each time, and stop after a few tries.
        const tries = Number(sessionStorage.getItem(retryKey) || 0);
        if (tries >= 5) {
            countdown.textContent = 'The room should be open now. Reload this page to join.';
            return;
        }
        sessionStorage.setItem(retryKey, String(tries + 1));
        countdown.textContent = 'Opening the room…';
        setTimeout(() => location.reload(), tries === 0 ? 1000 : tries * 10000);
    }

    let last = '';
    function tick() {
        if (opening) return;
        const remaining = opensAt - serverNow();
        if (remaining <= 0) {
            open();
            return;
        }
        // Announced politely, and only when the wording changes (at most once a minute).
        const text = describe(remaining);
        if (text !== last) countdown.textContent = last = text;
    }

    if (opensAt - serverNow() > 0) sessionStorage.removeItem(retryKey);
    tick();
    setInterval(tick, 1000);
    // Background tabs slow their timers; catch up as soon as the tab is back.
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && tick());
}
