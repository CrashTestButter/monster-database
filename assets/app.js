import './stimulus_bootstrap.js';
import './styles/app.css';

// Select all text on focus for number inputs - easier to override values
document.addEventListener('focusin', (e) => {
    if (e.target.matches('input[type="number"]')) {
        e.target.select();
    }
});

// Bind data-color to --badge-color CSS variable on .collection-badge elements.
// Runs on initial load and after every Turbo frame render (gallery uses turbo-frame).
function initBadgeColors() {
    document.querySelectorAll('[data-color]').forEach(el => {
        el.style.setProperty('--badge-color', el.dataset.color);
    });
}
document.addEventListener('DOMContentLoaded', initBadgeColors);
document.addEventListener('turbo:frame-render', initBadgeColors);
