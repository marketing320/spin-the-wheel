import { mountWheelPreview } from '../spin/wheel-face';

/** Draws the live campaign's wheel on /admin/wheel. */
function boot() {
    document.querySelectorAll('[data-wheel-preview]').forEach((node) => {
        mountWheelPreview(node, JSON.parse(node.dataset.wheelPreview));
    });
}

document.addEventListener('livewire:navigated', boot);
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
