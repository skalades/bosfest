/**
 * BOSFEST / STM CUP — Editorial Motion & Tactile 3D Card Tilt Engine
 * Handles scroll hairline progress, intersection reveal, tabular counters,
 * and restrained perspective tilt with subtle specular sheen.
 */

const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isFinePointer = () =>
    window.matchMedia && window.matchMedia('(pointer: fine)').matches;

export function initScrollProgress() {
    const bar = document.querySelector('[data-scroll-progress]');
    if (!bar || bar.dataset.bound) return;
    bar.dataset.bound = '1';

    let ticking = false;
    const update = () => {
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const pct = scrollable > 0 ? Math.min(100, Math.max(0, (window.scrollY / scrollable) * 100)) : 0;
        bar.style.width = `${pct.toFixed(1)}%`;
        ticking = false;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        },
        { passive: true },
    );

    update();
}

function animateCounter(el) {
    if (el.dataset.counted) return;
    el.dataset.counted = '1';

    const target = Number.parseFloat(el.dataset.counter || '0');
    const suffix = el.dataset.suffix || '';
    const prefix = el.dataset.prefix || '';
    const duration = Number.parseInt(el.dataset.duration || '950', 10);

    if (prefersReducedMotion() || Number.isNaN(target) || target === 0) {
        el.textContent = `${prefix}${Math.round(target)}${suffix}`;
        return;
    }

    const start = performance.now();
    const step = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 4);
        const value = Math.round(eased * target);
        el.textContent = `${prefix}${value}${suffix}`;

        if (progress < 1) {
            window.requestAnimationFrame(step);
        } else {
            el.textContent = `${prefix}${Math.round(target)}${suffix}`;
        }
    };

    window.requestAnimationFrame(step);
}

export function initRevealAndCounters() {
    const revealEls = Array.from(document.querySelectorAll('[data-reveal]:not(.is-visible)'));
    const counterEls = Array.from(document.querySelectorAll('[data-counter]:not([data-counted])'));

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
        revealEls.forEach((el) => el.classList.add('is-visible'));
        counterEls.forEach((el) => animateCounter(el));
        return;
    }

    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -24px 0px' },
    );

    revealEls.forEach((el) => revealObserver.observe(el));

    const counterObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                animateCounter(entry.target);
                counterObserver.unobserve(entry.target);
            });
        },
        { threshold: 0.25 },
    );

    counterEls.forEach((el) => counterObserver.observe(el));
}

/**
 * Restrained 3D perspective tilt on key tactile cards (`[data-tilt-card]`).
 * Updates CSS custom properties `--rx`, `--ry`, `--gx`, `--gy` cleanly on RAF.
 */
export function initTiltCards() {
    if (prefersReducedMotion() || !isFinePointer()) return;

    document.querySelectorAll('[data-tilt-card]').forEach((card) => {
        if (card.dataset.tiltBound === '1') return;
        card.dataset.tiltBound = '1';

        const maxDeg = Number.parseFloat(card.dataset.tiltMax || '5');
        let raf = 0;
        let rx = 0;
        let ry = 0;
        let gx = 50;
        let gy = 50;

        const apply = () => {
            card.style.setProperty('--rx', `${rx.toFixed(2)}deg`);
            card.style.setProperty('--ry', `${ry.toFixed(2)}deg`);
            card.style.setProperty('--gx', `${gx.toFixed(1)}%`);
            card.style.setProperty('--gy', `${gy.toFixed(1)}%`);
            raf = 0;
        };

        card.addEventListener('pointermove', (e) => {
            const rect = card.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;

            ry = (px - 0.5) * (maxDeg * 2);
            rx = (0.5 - py) * (maxDeg * 2);
            gx = px * 100;
            gy = py * 100;

            if (!raf) raf = window.requestAnimationFrame(apply);
        });

        card.addEventListener('pointerleave', () => {
            if (raf) {
                window.cancelAnimationFrame(raf);
                raf = 0;
            }
            card.style.setProperty('--rx', '0deg');
            card.style.setProperty('--ry', '0deg');
            card.style.setProperty('--gx', '50%');
            card.style.setProperty('--gy', '50%');
        });
    });
}
