import { contrastColor } from './wheel-face';

/** Length of the longest word, for the `.fit-text` sizing utility. */
export function longestWord(text) {
    return Math.max(4, ...String(text || '').split(/\s+/).map((word) => word.length));
}

/** Set display text and let `.fit-text` size it to its longest word. */
export function setFitText(node, text) {
    if (!node) return;
    node.textContent = text;
    node.style.setProperty('--chars', longestWord(text));
}

/**
 * The "prize under the pointer" panel, shared by the player page and every
 * event screen. Elements are looked up on each call because Lucide replaces
 * the placeholder <i> with an <svg> after load, which would leave a cached
 * reference pointing at a detached node.
 */
export function showPointerPrize(segment) {
    const name = document.getElementById('pointer-prize-name');
    if (!segment || !name) return;

    const chip = document.getElementById('pointer-prize-chip');
    const image = document.getElementById('pointer-prize-image');
    const icon = document.getElementById('pointer-prize-icon');
    const color = segment.color || '#12357a';

    setFitText(name, segment.label || '');
    if (chip) {
        chip.style.background = color;
        chip.style.color = contrastColor(color);
    }
    image?.classList.toggle('hidden', !segment.image);
    icon?.classList.toggle('hidden', Boolean(segment.image));
    if (image && segment.image && image.getAttribute('src') !== segment.image) image.src = segment.image;
}
