/**
 * Scroll reveals for the public pages.
 *
 * Runs only when the visitor has not asked for reduced motion (the matching
 * styles in resources/css/nw-motion.css use the same media query). Without
 * JavaScript nothing is marked, so every element simply stays visible.
 *
 * Elements are chosen by the design-system classes they already use, so any
 * new section built from the same components animates the same way.
 */

// Revealed as one block.
const REVEAL_ITEMS = [
    '.nw-section-heading',
    '.nw-resources__heading',
    '.nw-audience-switch',
    '.nw-audience-grid',
    '.nw-editorial',
    '.nw-mission',
    '.nw-services-overview__intro',
    '.nw-services-candidates__copy',
    '.nw-services-candidates__visual',
    '.nw-faq',
    '.nw-how-feature',
    '.nw-how-process__heading',
    '.nw-how-step',
    '.nw-how-contact__card',
    '.nw-cta__inner',
];

// Children revealed one after another.
const REVEAL_GROUPS = [
    '.nw-job-grid:not(.nw-job-grid--results)',
    '.nw-category-grid',
    '.nw-feature-grid',
    '.nw-resource-grid',
    '.nw-values',
    '.nw-contact-grid',
    '.nw-services-list',
];

const STAGGER_MS = 70;
const MAX_STAGGER_STEPS = 6;
const SETTLE_MS = 900;

const isOnScreen = (element) => {
    const rect = element.getBoundingClientRect();
    return rect.top < window.innerHeight && rect.bottom > 0;
};

export function initializeMotion(root = document) {
    if (!('IntersectionObserver' in window) || !window.matchMedia('(prefers-reduced-motion: no-preference)').matches) return;
    // Public pages only; the workspace layouts do not include the site header.
    if (!document.querySelector('body > .nw-header')) return;

    // Once revealed, hand the element back to its own styles (hover transitions etc.).
    const settle = (element, delay) => window.setTimeout(() => {
        element.removeAttribute('data-reveal');
        element.classList.remove('is-revealed');
        element.style.removeProperty('--nw-reveal-delay');
    }, SETTLE_MS + delay);

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const element = entry.target;
            observer.unobserve(element);
            element.classList.add('is-revealed');
            settle(element, Number.parseInt(element.style.getPropertyValue('--nw-reveal-delay'), 10) || 0);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    const mark = (element, delay = 0) => {
        // Content already on screen at load is never hidden, so nothing flickers.
        if (element.hasAttribute('data-reveal') || isOnScreen(element)) return;
        element.setAttribute('data-reveal', '');
        if (delay) element.style.setProperty('--nw-reveal-delay', `${delay}ms`);
        observer.observe(element);
    };

    root.querySelectorAll(REVEAL_ITEMS.join(',')).forEach((element) => mark(element));
    root.querySelectorAll(REVEAL_GROUPS.join(',')).forEach((group) => {
        [...group.children].forEach((child, index) => mark(child, Math.min(index, MAX_STAGGER_STEPS) * STAGGER_MS));
    });
}
