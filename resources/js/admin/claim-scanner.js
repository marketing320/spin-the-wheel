import { Html5Qrcode, Html5QrcodeSupportedFormats as Format } from 'html5-qrcode';

/**
 * Camera scanner for the staff Redeem Prize page. Reads the winner's QR code or
 * barcode, and the retail barcodes found on packaging. Each new code becomes a
 * `code-scanned` window event, which the blade view forwards to Livewire.
 *
 * The page sends `claim-scanner` events saying whether a scan is expected. Once
 * staff switch the camera on it stays on across customers, pausing in between.
 */
const FORMATS = [
    Format.QR_CODE,
    Format.CODE_128,
    Format.CODE_39,
    Format.EAN_13,
    Format.EAN_8,
    Format.UPC_A,
    Format.UPC_E,
];

// A code held in view is read many times a second; it counts once until it has
// been out of view for this long.
const REPEAT_GAP_MS = 2000;

// The library reads frames at the size they are laid out, and phone-sized frames
// lose the thin bars of a barcode. So it is laid out this wide and scaled down
// to fit the page.
const READ_WIDTH = 960;

let wanted = false;
let expected = true;
let scanner = null;
let queue = Promise.resolve();
let lastCode = null;
let lastSeenAt = 0;

const toggle = () => document.getElementById('claim-scanner-toggle');
const region = () => document.getElementById('claim-scanner-region');
const frame = () => document.getElementById('claim-scanner-frame');

const fit = new ResizeObserver(() => {
    if (!region() || !frame()?.clientWidth) return;
    const scale = frame().clientWidth / READ_WIDTH;
    region().style.width = `${READ_WIDTH}px`;
    region().style.transform = `scale(${scale})`;
    frame().style.height = scanner ? `${region().offsetHeight * scale}px` : '';
});

const readArea = (width, height) => ({
    width: Math.round(width * 0.85),
    height: Math.round(Math.min(width * 0.6, height * 0.85)),
});

function onDecode(code) {
    const now = Date.now();
    const repeat = code === lastCode && now - lastSeenAt < REPEAT_GAP_MS;
    lastCode = code;
    lastSeenAt = now;
    if (!repeat) window.dispatchEvent(new CustomEvent('code-scanned', { detail: { code } }));
}

async function apply() {
    const shouldRun = wanted && expected && Boolean(region());

    if (shouldRun && !scanner) {
        frame().classList.remove('hidden');
        region().style.width = `${READ_WIDTH}px`;
        fit.observe(region());
        fit.observe(frame());
        const next = new Html5Qrcode('claim-scanner-region', { formatsToSupport: FORMATS, verbose: false });
        try {
            await next.start({ facingMode: 'environment' }, {
                fps: 8,
                qrbox: readArea,
                videoConstraints: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
            }, onDecode, () => {});
            scanner = next;
        } catch (error) {
            console.warn('Camera scan unavailable:', error);
            wanted = false;
            window.dispatchEvent(new CustomEvent('admin-toast', {
                detail: { message: 'Could not open the camera. Type the code or use a scanner instead.' },
            }));
        }
    } else if (!shouldRun && scanner) {
        const old = scanner;
        scanner = null;
        fit.disconnect();
        await old.stop().catch(() => {});
        try {
            old.clear();
        } catch {
            /* the page has already been replaced */
        }
    }

    frame()?.classList.toggle('hidden', !scanner);
    const button = toggle();
    if (button) button.textContent = wanted ? 'Stop camera' : 'Scan with camera';
}

// One change at a time: starting and stopping a camera both take a moment.
const sync = () => {
    queue = queue.then(apply);
    return queue;
};

document.addEventListener('click', (event) => {
    if (!event.target.closest?.('#claim-scanner-toggle')) return;
    wanted = !wanted;
    sync();
});

window.addEventListener('claim-scanner', (event) => {
    expected = Boolean(event.detail?.on);
    sync();
    // Never focus Hand over: a stray Enter from a scanner would press it.
    const target = expected ? !wanted && 'claim-code' : 'redeem-popup';
    if (target) requestAnimationFrame(() => document.getElementById(target)?.focus({ preventScroll: true }));
});

document.addEventListener('livewire:navigating', () => {
    wanted = false;
    expected = true;
    sync();
});
