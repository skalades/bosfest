/**
 * BOSFEST / STM CUP — Landing Page Orchestrator
 * Dynamically code-splits Three.js so the 3D Futsal Arena chunk only loads
 * on pages containing `[data-arena-3d]`, keeping admin & subpages fast.
 */

import { initRevealAndCounters, initScrollProgress, initTiltCards } from './landing/motion';

let activeArenaInstance = null;
let arenaLoading = false;

function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

async function mountArenaIfPresent() {
    const stageEl = document.querySelector('[data-arena-3d]');

    if (!stageEl) {
        if (activeArenaInstance) {
            activeArenaInstance.destroy();
            activeArenaInstance = null;
        }
        return;
    }

    if (activeArenaInstance || arenaLoading) return;

    arenaLoading = true;
    try {
        const { initArena3D } = await import('./landing/arena-3d');
        if (document.contains(stageEl)) {
            activeArenaInstance = initArena3D();
        }
    } finally {
        arenaLoading = false;
    }
}

export function initLandingAnimations() {
    if (!prefersReducedMotion()) {
        document.documentElement.classList.add('js-anim');
    }

    initScrollProgress();
    initTiltCards();
    mountArenaIfPresent();

    window.requestAnimationFrame(() => {
        initRevealAndCounters();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLandingAnimations);
} else {
    initLandingAnimations();
}

document.addEventListener('livewire:navigated', () => {
    if (activeArenaInstance) {
        activeArenaInstance.destroy();
        activeArenaInstance = null;
    }
    initLandingAnimations();
});
