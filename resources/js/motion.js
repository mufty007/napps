/**
 * Motion directives (PRD: Animation guidelines).
 *
 *   x-reveal="80"        fade + rise when scrolled into view (optional delay in ms)
 *   x-count-up="1234"    count a number up when visible (.currency for ₦)
 *   x-pop / x-pop.click  quick scale pop on insert / on click
 *   $pop(el)             imperative pop
 *   [data-enter]         children fade/slide up on load (page headers, auth)
 *
 * Everything runs on the browser's own Web Animations API: nothing is
 * downloaded, so content is never held invisible while a library loads on a
 * slow connection. Content already on screen when the page opens is shown at
 * once (no fade on first paint); only what scrolls into view later animates.
 * Every effect stays under 300 ms, animates only transform/opacity, never
 * blocks a tap, and is skipped entirely under prefers-reduced-motion.
 */

const DURATION = 280;
const EASE = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
const RISE = [
    { opacity: 0, transform: 'translateY(10px)' },
    { opacity: 1, transform: 'none' },
];

export const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const canAnimate = () => typeof Element !== 'undefined' && typeof Element.prototype.animate === 'function';

function inViewport(el) {
    const rect = el.getBoundingClientRect();

    return rect.top < window.innerHeight && rect.bottom > 0;
}

function whenVisible(el, callback) {
    if (!('IntersectionObserver' in window)) {
        callback();
        return () => {};
    }

    const observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                callback();
            }
        },
        { rootMargin: '0px 0px -8% 0px' },
    );

    observer.observe(el);

    return () => observer.disconnect();
}

export function pop(el) {
    if (!el || prefersReducedMotion() || !canAnimate()) return;

    el.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.16)', offset: 0.42 }, { transform: 'scale(1)' }], {
        duration: 260,
        easing: 'ease-out',
    });
}

export function registerMotion(Alpine) {
    // Only elements below the fold on first load are hidden and revealed; the
    // first screen is painted straight away so nothing waits on JavaScript.
    let firstPaint = true;
    requestAnimationFrame(() => requestAnimationFrame(() => (firstPaint = false)));

    Alpine.directive('reveal', (el, { expression }, { cleanup }) => {
        if (prefersReducedMotion() || !canAnimate()) return;
        if (firstPaint && inViewport(el)) return;

        // Blade renders a bare attribute as x-reveal="x-reveal", so only digits count as a delay.
        const delay = /^\d+$/.test(expression ?? '') ? Math.min(Number(expression), 240) : 0;
        el.style.opacity = '0';

        cleanup(
            whenVisible(el, () => {
                el.style.opacity = '';
                el.animate(RISE, { duration: DURATION, delay, easing: EASE, fill: 'backwards' });
            }),
        );
    });

    Alpine.directive('count-up', (el, { expression, modifiers }, { evaluate, cleanup }) => {
        const target = Number(evaluate(expression)) || 0;
        const format = new Intl.NumberFormat(
            'en-NG',
            modifiers.includes('currency')
                ? { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }
                : { maximumFractionDigits: modifiers.includes('decimal') ? 1 : 0 },
        );

        el.textContent = format.format(target);

        if (prefersReducedMotion() || target === 0 || (firstPaint && inViewport(el))) return;

        cleanup(
            whenVisible(el, () => {
                const start = performance.now();
                const tick = (now) => {
                    const t = Math.min(1, (now - start) / DURATION);
                    const eased = 1 - (1 - t) * (1 - t);
                    el.textContent = format.format(target * eased);
                    if (t < 1) requestAnimationFrame(tick);
                    else el.textContent = format.format(target);
                };
                requestAnimationFrame(tick);
            }),
        );
    });

    Alpine.directive('pop', (el, { modifiers }, { cleanup }) => {
        if (modifiers.includes('click')) {
            const handler = () => pop(el);
            el.addEventListener('click', handler);
            cleanup(() => el.removeEventListener('click', handler));
            return;
        }

        pop(el);
    });

    Alpine.magic('pop', () => (el) => pop(el));

    // data-enter: stagger children in (page headers, auth). On first load the
    // header is already painted, so only soft navigations (navigate.js) animate.
    document.addEventListener('napps:navigated', () => enter(document.getElementById('main') ?? document));
}

function enter(scope) {
    if (prefersReducedMotion() || !canAnimate()) return;

    scope.querySelectorAll('[data-enter]').forEach((root) => {
        [...root.children].forEach((child, index) => {
            child.animate(RISE, { duration: DURATION, delay: index * 50, easing: EASE, fill: 'backwards' });
        });
    });
}
