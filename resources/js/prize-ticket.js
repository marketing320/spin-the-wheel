/**
 * Keeps every ticket on a winner's phone in step with the counter: the win
 * popup, the result page and My Prizes. The server sends new HTML only when a
 * code is redeemed, expires or has its redemption undone, so the QR code and
 * barcode leave the screen by themselves.
 */
const CHECK_EVERY_MS = 3000;
// A redeemed ticket only changes if an admin undoes it.
const SETTLED_EVERY_MS = 15000;

const checkedAt = new WeakMap();

async function check(ticket) {
    checkedAt.set(ticket, Date.now());
    const url = new URL(ticket.dataset.prizeTicket, window.location.href);
    const before = ticket.dataset.status || '';
    url.searchParams.set('status', before);

    let data;
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!response.ok) return;
        data = await response.json();
    } catch {
        return; // offline: try again on the next tick
    }

    if (!data.html || (ticket.dataset.status || '') !== before) return;

    ticket.innerHTML = data.html;
    ticket.dataset.status = data.status;
    ticket.classList.remove('hidden');

    const usable = data.status === 'pending';
    document.querySelectorAll('[data-while-usable]').forEach((el) => el.classList.toggle('hidden', !usable));
    if (before) window.dispatchEvent(new CustomEvent('prize-ticket-changed', { detail: { status: data.status } }));
}

function checkAll(force = false) {
    if (document.hidden) return;
    document.querySelectorAll('[data-prize-ticket]').forEach((ticket) => {
        const settled = ticket.dataset.status && ticket.dataset.status !== 'pending';
        const wait = settled ? SETTLED_EVERY_MS : 0;
        if (force || Date.now() - (checkedAt.get(ticket) || 0) >= wait) check(ticket);
    });
}

/** Turn an empty element into a live ticket. It stays hidden until loaded. */
export function showTicket(element, url) {
    element.dataset.prizeTicket = url;
    element.dataset.status = '';
    return check(element);
}

setInterval(checkAll, CHECK_EVERY_MS);
// A phone waking up, or the Back button restoring an old page, may be out of date.
document.addEventListener('visibilitychange', () => checkAll(true));
window.addEventListener('pageshow', (event) => event.persisted && checkAll(true));
window.addEventListener('online', () => checkAll(true));
