/**
 * Draws the wheel face (glossy slices, gold dividers, prize picture and name)
 * to a 2D canvas. Kept free of Three.js so light pages (landing hero, admin
 * preview) can show the real wheel cheaply. The gold rim, pointer and hub are
 * separate still images: see components/wheel.blade.php.
 *
 * Layout convention (must match App\Services\WheelAnimationService):
 *   segment i occupies clockwise angles [i*seg, (i+1)*seg) starting at the top.
 */

const INK = '#0a1430';
const LABEL_FONT = '"Montserrat"';
const LABEL_WEIGHT = 800;
const LINE_HEIGHT = 1.08;
const MIN_FONT_RATIO = 0.045;
const MAX_FONT_RATIO = 0.115;
// The fixed rim covers everything beyond this share of the radius.
const VISIBLE_RADIUS = 0.93;
// Above this many slots a slice is too narrow for a picture over a name.
const MAX_UPRIGHT_SLOTS = 10;

const labelFont = (size) => `${LABEL_WEIGHT} ${size}px ${LABEL_FONT}, sans-serif`;

function channels(hex) {
    const c = (hex || '').replace('#', '');
    return [0, 2, 4].map((i) => parseInt(c.substring(i, i + 2), 16) || 0);
}

/** Mix a colour towards black (amount < 0) or white (amount > 0). */
function shade(hex, amount) {
    const target = amount < 0 ? 0 : 255;
    const mixed = channels(hex).map((v) => Math.round(v + (target - v) * Math.abs(amount)));
    return `rgb(${mixed.join(',')})`;
}

/** Pick ink or white text, whichever has the higher WCAG contrast. */
export function contrastColor(hex) {
    const luminance = channels(hex)
        .map((v) => v / 255)
        .map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4))
        .reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);

    // White on mid-tone brand colours reads better than ink, so only switch
    // once white drops under 3:1 (large-text minimum).
    return 1.05 / (luminance + 0.05) < 3 ? INK : '#ffffff';
}

const pictures = new Map(); // url -> { image, ready }

function loadPicture(url) {
    if (!pictures.has(url)) {
        const image = new Image();
        // A picture from another host must not taint the canvas: WebGL would
        // refuse the whole wheel. Without CORS it simply is not drawn. Our own
        // pictures skip this, so the pointer panel can reuse them instantly.
        if (new URL(url, window.location.href).origin !== window.location.origin) image.crossOrigin = 'anonymous';
        image.decoding = 'async';
        const ready = new Promise((resolve) => {
            image.onload = () => resolve(true);
            image.onerror = () => resolve(false);
        });
        image.src = url;
        pictures.set(url, { image, ready });
    }
    return pictures.get(url);
}

function pictureOf(segment) {
    const image = segment.image ? pictures.get(segment.image)?.image : null;
    return image?.complete && image.naturalWidth ? image : null;
}

/** Calls `redraw` as the label font and each prize picture become usable. */
export function onWheelAssets(segments, redraw) {
    if (document.fonts?.load) document.fonts.load(labelFont(40)).then(redraw, () => {});
    new Set((segments || []).map((s) => s.image).filter(Boolean)).forEach((url) => {
        loadPicture(url).ready.then((ok) => ok && redraw());
    });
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

/** Cut a label down until it fits the given width. */
function shorten(ctx, label, width) {
    if (ctx.measureText(label).width <= width) return label;
    let text = label;
    while (text.length > 1 && ctx.measureText(`${text}…`).width > width) text = text.slice(0, -1);
    return `${text.trim()}…`;
}

/** Widest text that fits a slice between two distances from the centre. */
function chord(r, halfAngle, top, bottom) {
    const rim = Math.sqrt(Math.max(0, (r * VISIBLE_RADIUS) ** 2 - top ** 2));
    const sides = halfAngle >= Math.PI / 2 ? Infinity : bottom * Math.tan(halfAngle) * 0.92;
    return 2 * Math.min(rim, sides);
}

/** Largest size (and line split) whose lines all fit across the slice. */
function fitUpright(ctx, label, { r, top, halfAngle }) {
    const max = Math.round(r * MAX_FONT_RATIO);
    const min = Math.max(6, Math.round(r * MIN_FONT_RATIO));
    let best = null;

    lineOptions(label).forEach((lines) => {
        for (let size = max; size >= min; size -= 1) {
            ctx.font = labelFont(size);
            const fits = lines.every((line, i) => {
                const y = top - i * size * LINE_HEIGHT;
                return ctx.measureText(line).width <= chord(r, halfAngle, y, y - size);
            });
            if (fits) {
                if (!best || size > best.size) best = { lines, size };
                break;
            }
        }
    });

    if (best) return best;

    ctx.font = labelFont(min);
    return { lines: [shorten(ctx, label, chord(r, halfAngle, top, top - min))], size: min };
}

/** Largest size (and line split) that fits along a narrow slice. */
function fitRadial(ctx, label, { r, outer, inner, halfAngle }) {
    const max = Math.round(r * MAX_FONT_RATIO);
    const min = Math.max(6, Math.round(r * MIN_FONT_RATIO));
    let best = null;

    lineOptions(label).forEach((lines) => {
        for (let size = max; size >= min; size -= 1) {
            ctx.font = labelFont(size);
            const innerEdge = outer - Math.max(...lines.map((line) => ctx.measureText(line).width));
            if (innerEdge >= inner && lines.length * size * LINE_HEIGHT <= 2 * innerEdge * Math.tan(halfAngle) * 0.9) {
                if (!best || size > best.size) best = { lines, size };
                break;
            }
        }
    });

    if (best) return best;

    ctx.font = labelFont(min);
    return { lines: [shorten(ctx, label, outer - inner)], size: min };
}

/** Draw a picture centred on x, inside a box, without cropping it. */
function drawPicture(ctx, image, x, y, width, height) {
    const scale = Math.min(width / image.naturalWidth, height / image.naturalHeight);
    const w = image.naturalWidth * scale;
    const h = image.naturalHeight * scale;
    ctx.drawImage(image, x - w / 2, y - h / 2, w, h);
}

/** Name across the slice near the rim, picture below it, both pointing out. */
function drawUpright(ctx, segment, { r, seg, size, fit }) {
    const top = r * 0.87;
    const block = 2 * size * LINE_HEIGHT; // two lines, so all pictures line up
    const lead = ((2 - fit.lines.length) * size * LINE_HEIGHT) / 2;

    ctx.rotate(seg / 2 + Math.PI / 2);
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    ctx.font = labelFont(size);
    fit.lines.forEach((line, n) => ctx.fillText(line, 0, -top + lead + n * size * LINE_HEIGHT));

    const image = pictureOf(segment);
    if (!image) return;

    const upper = top - block - r * 0.02;
    const slope = seg / 2 >= Math.PI / 2 ? 10 : Math.tan(seg / 2) * 0.88;
    const aspect = image.naturalWidth / image.naturalHeight;
    const height = Math.min(upper - r * 0.24, r * 0.34, (r * 0.6) / aspect, (upper * slope) / (aspect / 2 + slope));
    drawPicture(ctx, image, 0, -(upper - height / 2), height * aspect, height);
}

/** Picture at the rim, then the name running along the slice. */
function drawRadial(ctx, segment, { seg, size, fit, outer, icon }) {
    ctx.rotate(seg / 2);
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';
    ctx.font = labelFont(size);
    fit.lines.forEach((line, n) => {
        ctx.fillText(line, outer, (n - (fit.lines.length - 1) / 2) * size * LINE_HEIGHT);
    });

    const image = pictureOf(segment);
    if (image) drawPicture(ctx, image, outer + icon * 0.58, 0, icon, icon);
}

/** Draw the wheel face onto a new square canvas, edge to edge. */
export function drawWheelFace(segments, size) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const ctx = canvas.getContext('2d');
    const c = size / 2;
    const r = c - 1;
    const list = segments?.length ? segments : [{ color: '#12357a', label: '' }];
    const seg = (Math.PI * 2) / list.length;
    const start = (i) => i * seg - Math.PI / 2; // slice 0 begins at 12 o'clock

    const upright = list.length <= MAX_UPRIGHT_SLOTS;
    const icon = Math.min(r * 0.2, 2 * r * 0.7 * Math.tan(seg / 2) * 0.9);
    const outer = r * 0.9 - icon * 1.15;
    const fits = list.map((s) => {
        const label = String(s.label ?? '');
        return upright
            ? fitUpright(ctx, label, { r, top: r * 0.87, halfAngle: seg / 2 })
            : fitRadial(ctx, label, { r, outer, inner: r * 0.24, halfAngle: seg / 2 });
    });
    // Keep sizes close together so no prize looks more important than another.
    const cap = Math.min(...fits.map((f) => f.size)) * 1.3;

    list.forEach((s, i) => {
        const color = s.color || '#12357a';
        const gloss = ctx.createRadialGradient(c, c, r * 0.12, c, c, r);
        gloss.addColorStop(0, shade(color, -0.45));
        gloss.addColorStop(0.45, shade(color, 0.06));
        gloss.addColorStop(0.8, color);
        gloss.addColorStop(1, shade(color, -0.4));

        ctx.beginPath();
        ctx.moveTo(c, c);
        ctx.arc(c, c, r, start(i), start(i) + seg);
        ctx.closePath();
        ctx.fillStyle = gloss;
        ctx.fill();
    });

    if (list.length > 1) {
        const gold = ctx.createRadialGradient(c, c, 0, c, c, r);
        gold.addColorStop(0, '#f6d392');
        gold.addColorStop(0.55, '#b98238');
        gold.addColorStop(1, '#ffe7b5');
        [[Math.max(4, size / 110), 'rgba(2,6,17,.45)'], [Math.max(2, size / 250), gold]].forEach(([width, style]) => {
            ctx.lineWidth = width;
            ctx.strokeStyle = style;
            ctx.beginPath();
            list.forEach((_, i) => {
                ctx.moveTo(c, c);
                ctx.lineTo(c + r * Math.cos(start(i)), c + r * Math.sin(start(i)));
            });
            ctx.stroke();
        });
    }

    list.forEach((s, i) => {
        const fontSize = Math.round(Math.min(fits[i].size, cap));
        ctx.save();
        ctx.translate(c, c);
        ctx.rotate(start(i));
        ctx.fillStyle = contrastColor(s.color || '#12357a');
        const layout = { r, seg, size: fontSize, fit: fits[i], outer, icon };
        if (upright) drawUpright(ctx, s, layout);
        else drawRadial(ctx, s, layout);
        ctx.restore();
    });

    return canvas;
}

/** Mount a plain 2D wheel (no WebGL) that redraws as its artwork loads. */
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
    onWheelAssets(segments, draw);
}
