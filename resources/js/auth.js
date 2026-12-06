/**
 * BOSFEST / STM CUP — Modular Auth Page Interactivity
 * Clean, understated micro-interactions: password toggle, Caps Lock warning,
 * email check, subtle court blueprint parallax, role drawer, and submit guard.
 */

function initAuthExperience() {
    const root = document.querySelector('[data-auth-root]');
    if (!root || root.dataset.authBound) return;
    root.dataset.authBound = '1';

    // 1. Show / Hide Password Toggle
    const passwordInput = root.querySelector('[data-auth-password]');
    const toggleBtn = root.querySelector('[data-password-toggle]');
    const eyeShow = root.querySelector('[data-eye-show]');
    const eyeHide = root.querySelector('[data-eye-hide]');

    if (passwordInput && toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', String(isHidden));
            toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            if (eyeShow && eyeHide) {
                eyeShow.classList.toggle('hidden', isHidden);
                eyeHide.classList.toggle('hidden', !isHidden);
            }
            passwordInput.focus();
        });
    }

    // 2. Caps Lock Warning
    const capsBadge = root.querySelector('[data-caps-warning]');
    if (passwordInput && capsBadge) {
        const checkCaps = (e) => {
            if (typeof e.getModifierState === 'function') {
                capsBadge.classList.toggle('hidden', !e.getModifierState('CapsLock'));
            }
        };
        passwordInput.addEventListener('keydown', checkCaps);
        passwordInput.addEventListener('keyup', checkCaps);
        passwordInput.addEventListener('blur', () => capsBadge.classList.add('hidden'));
    }

    // 3. Subtle Live Email Format Indicator
    const emailInput = root.querySelector('[data-auth-email]');
    const emailValidIcon = root.querySelector('[data-email-valid]');
    if (emailInput && emailValidIcon) {
        const updateEmailState = () => {
            const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim());
            emailValidIcon.classList.toggle('opacity-100', ok);
            emailValidIcon.classList.toggle('scale-100', ok);
            emailValidIcon.classList.toggle('opacity-0', !ok);
            emailValidIcon.classList.toggle('scale-75', !ok);
        };
        emailInput.addEventListener('input', updateEmailState);
        updateEmailState();
    }

    // 4. Subtle Architectural Court Blueprint Parallax
    const courtStage = root.querySelector('[data-auth-court-stage]');
    const courtSvg = root.querySelector('[data-auth-court-svg]');
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (courtStage && courtSvg && !reduced) {
        courtStage.addEventListener('pointermove', (e) => {
            const rect = courtStage.getBoundingClientRect();
            const dx = ((e.clientX - rect.left) / rect.width - 0.5) * -14;
            const dy = ((e.clientY - rect.top) / rect.height - 0.5) * -14;
            courtSvg.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0) scale(1.03)`;
        });
        courtStage.addEventListener('pointerleave', () => {
            courtSvg.style.transform = 'translate3d(0, 0, 0) scale(1)';
        });
    }

    // 5. Clean Collapsible Role Directory
    const drawerToggle = root.querySelector('[data-role-drawer-toggle]');
    const drawerBody = root.querySelector('[data-role-drawer]');
    const drawerIcon = root.querySelector('[data-role-drawer-icon]');
    if (drawerToggle && drawerBody) {
        drawerToggle.addEventListener('click', () => {
            const willOpen = drawerBody.classList.contains('hidden');
            drawerBody.classList.toggle('hidden', !willOpen);
            drawerToggle.setAttribute('aria-expanded', String(willOpen));
            if (drawerIcon) {
                drawerIcon.classList.toggle('rotate-180', willOpen);
            }
        });
    }

    // 6. Submit Loading Guard
    const form = root.querySelector('[data-auth-form]');
    const submitBtn = root.querySelector('[data-auth-submit]');
    const submitIdle = root.querySelector('[data-submit-idle]');
    const submitBusy = root.querySelector('[data-submit-busy]');
    if (form && submitBtn) {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) return;
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-85', 'cursor-wait');
            if (submitIdle && submitBusy) {
                submitIdle.classList.add('hidden');
                submitBusy.classList.remove('hidden');
                submitBusy.classList.add('inline-flex');
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAuthExperience);
} else {
    initAuthExperience();
}
