/**
 * Draws the flat pixel-art wheel face to a 2D canvas. Kept free of Three.js so
 * light pages (landing hero, admin preview) can show the real wheel cheaply.
 *
 * Layout convention (must match App\Services\WheelAnimationService):
 *   segment i occupies clockwise angles [i*seg, (i+1)*seg) starting at the top.
 */

const INK = '#0f172a';
// Pixel font whose digits stay distinct at small sizes (RM5 vs RM8 matters).
const LABEL_FONT = '"Jersey 15"';
const LINE_HEIGHT = 0.86;
const MIN_FONT_RATIO = 0.06;
const MAX_FONT_RATIO = 0.21;

/** Pick ink or white text, whichever has the higher WCAG contrast. */
export function contrastColor(hex) {
    const c = (hex || '#888888').replace('#', '');
    const luminance = [0, 2, 4]
        .map((i) => (parseInt(c.substring(i, i + 2), 16) || 0) / 255)
        .map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4))
        .reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);

    // White on mid-tone brand colours reads better than ink, so only switch
    // once white drops under 3:1 (large-text minimum).
    return 1.05 / (luminance + 0.05) < 3 ? INK : '#ffffff';
}

/** Resolves once the label font is usable by canvas (or has failed to load). */
export function labelFontReady() {
    if (!document.fonts?.load) return Promise.resolve();
    return document.fonts.load(`400 40px ${LABEL_FONT}`).catch(() => {});
}

/** One line, plus the most balanced two-line split when there are spaces. */
function lineOptions(label) {
    const words = label.trim().split(/\s+/).filter(Boolean);
    const options = [[words.join(' ')]];

    if (words.length > 1) {
        const splits = words.slice(1).map((_, i) => [
            words.slice(0, i + 1).join(' '),
            words.slice(i + 1).join(' '),
        ]);
        splits.sort((a, b) => Math.max(...a.map((l) => l.length)) - Math.max(...b.map((l) => l.length)));
        options.push(splits[0]);
    }

    return options;
}

/** Largest font size (and line split) at which a label fits inside its wedge. */
function fitLabel(ctx, label, { r, outer, inner, halfAngle }) {
    const max = Math.round(r * MAX_FONT_RATIO);
    const min = Math.round(r * MIN_FONT_RATIO);
    let best = null;

    lineOptions(label).forEach((lines) => {
        for (let size = max; size >= min; size -= 1) {
            ctx.font = `400 ${size}px ${LABEL_FONT}, sans-serif`;
            const width = Math.max(...lines.map((line) => ctx.measureText(line).width));
            const innerEdge = outer - width;
            const wedge = halfAngle >= Math.PI / 2 ? Infinity : 2 * innerEdge * Math.tan(halfAngle) * 0.9;

            if (innerEdge >= inner && lines.length * size * LINE_HEIGHT <= wedge) {
                if (!best || size > best.size) best = { lines, size };
                break;
            }
        }
    });

    if (best) return best;

    // Too long even at the minimum size: shorten rather than overflow.
    ctx.font = `400 ${min}px ${LABEL_FONT}, sans-serif`;
    let text = label;
    while (text.length > 1 && ctx.measureText(`${text}…`).width > outer - inner) text = text.slice(0, -1);
    return { lines: [`${text.trim()}…`], size: min };
}

/** Draw the wheel face onto a new square canvas. */
export function drawWheelFace(segments, size) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const ctx = canvas.getContext('2d');
    const c = size / 2;
    const r = c - Math.round(size * 0.03);
    const list = segments?.length ? segments : [{ color: '#0e75bc', label: '' }];
    const seg = (Math.PI * 2) / list.length;
    const top = -Math.PI / 2; // 12 o'clock
    const border = Math.max(3, Math.round(size / 110));

    // Usable label band: clear of the fixed ring frame and the centre hub.
    const box = { r, outer: r * 0.91, inner: r * 0.29, halfAngle: seg / 2 };
    const fits = list.map((s) => fitLabel(ctx, String(s.label ?? ''), box));
    // Keep sizes close together so no prize looks more important than another.
    const cap = Math.min(...fits.map((f) => f.size)) * 1.3;

    list.forEach((s, i) => {
        const a0 = top + i * seg;
        const color = s.color || '#0e75bc';

        ctx.beginPath();
        ctx.moveTo(c, c);
        ctx.arc(c, c, r, a0, a0 + seg);
        ctx.closePath();
        ctx.fillStyle = color;
        ctx.fill();
        if (list.length > 1) {
            ctx.lineWidth = border;
            ctx.strokeStyle = INK;
            ctx.stroke();
        }

        const { lines, size: fitted } = fits[i];
        const fontSize = Math.round(Math.min(fitted, cap));
        ctx.save();
        ctx.translate(c, c);
        ctx.rotate(a0 + seg / 2);
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = contrastColor(color);
        ctx.font = `400 ${fontSize}px ${LABEL_FONT}, sans-serif`;
        lines.forEach((line, n) => {
            ctx.fillText(line, box.outer, (n - (lines.length - 1) / 2) * fontSize * LINE_HEIGHT);
        });
        ctx.restore();
    });

    return canvas;
}

/** Mount a plain 2D wheel (no WebGL) that redraws once the label font loads. */
export function mountWheelPreview(container, segments) {
    if (!container) return;
    const draw = () => {
        const size = Math.min(1200, Math.round((container.clientWidth || 320) * Math.min(window.devicePixelRatio || 1, 2)));
        const canvas = drawWheelFace(segments, size);
        canvas.className = 'block h-full w-full';
        canvas.setAttribute('aria-hidden', 'true');
        container.replaceChildren(canvas);
    };
    draw();
    labelFontReady().then(draw);
}
