import { prefersReducedMotion } from '../shared/utils.js';

/**
 * Page d'accueil et panneau de connexion SELLIO.
 * Chaque interaction est découpée dans une petite fonction facile à lire.
 */

// 1. Ouvrir le panneau de connexion
function openLogin(app, panel, overlay, focusTarget) {
    app.classList.add('login-open');
    panel.setAttribute('aria-hidden', 'false');
    overlay.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    const delay = prefersReducedMotion() ? 0 : 350;
    window.setTimeout(() => {
        if (focusTarget) focusTarget.focus({ preventScroll: true });
    }, delay);
}

// 2. Fermer le panneau de connexion
function closeLogin(app, panel, overlay, openBtn) {
    app.classList.remove('login-open');
    panel.setAttribute('aria-hidden', 'true');
    overlay.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (openBtn) openBtn.focus({ preventScroll: true });
}

// 3. Accessibilité clavier : Escape ferme, Tab reste dans le panneau
function setupKeyboard(app, panel, overlay, openBtn) {
    document.addEventListener('keydown', (event) => {
        if (!app.classList.contains('login-open')) return;

        if (event.key === 'Escape') {
            closeLogin(app, panel, overlay, openBtn);
            return;
        }

        if (event.key !== 'Tab') return;

        const selector = 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])';
        const focusable = Array.from(panel.querySelectorAll(selector)).filter((element) => {
            return !element.disabled && element.offsetParent !== null;
        });

        if (focusable.length === 0) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
}

// 4. Sélecteur de langue (FR / EN / AR)
function setupLanguageSwitch(app) {
    const localeSelect = document.querySelector('[data-locale-select]');
    const form = document.getElementById('locale-form');
    if (!localeSelect || !form) return;

    localeSelect.addEventListener('change', () => {
        app.classList.add('language-switching');
        app.setAttribute('aria-busy', 'true');

        const delay = prefersReducedMotion() ? 0 : 220;
        window.setTimeout(() => form.submit(), delay);
    });
}

// 5. Bouton œil pour afficher / masquer le mot de passe
function setupPasswordToggle(passwordInput) {
    const toggleBtn = document.getElementById('toggle-password');
    const eyeIcon = document.getElementById('eye-icon');
    const eyeOffIcon = document.getElementById('eye-off-icon');
    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', () => {
        const showPassword = passwordInput.type === 'password';
        passwordInput.type = showPassword ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', String(showPassword));

        if (eyeIcon) eyeIcon.classList.toggle('hidden', showPassword);
        if (eyeOffIcon) eyeOffIcon.classList.toggle('hidden', !showPassword);

        const label = showPassword ? toggleBtn.dataset.hideLabel : toggleBtn.dataset.showLabel;
        toggleBtn.setAttribute('aria-label', label || (showPassword ? 'Hide password' : 'Show password'));
    });
}

// 6. Afficher / masquer l'aide "mot de passe oublié"
function setupForgotHint() {
    const forgotBtn = document.getElementById('forgot-toggle');
    const forgotHint = document.getElementById('forgot-hint');
    if (!forgotBtn || !forgotHint) return;

    forgotBtn.addEventListener('click', () => {
        const isHidden = forgotHint.classList.toggle('hidden');
        forgotBtn.setAttribute('aria-expanded', String(!isHidden));
    });
}

// 7. Validation HTML5 et état de chargement lors de l'envoi du formulaire
function setupFormSubmit(app) {
    const form = document.getElementById('login-form');
    const submitBtn = document.getElementById('login-submit');
    const submitLabel = document.getElementById('login-submit-label');
    const spinner = document.getElementById('login-spinner');
    if (!form || !submitBtn) return;

    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.classList.add('is-loading');
        app.classList.add('is-submitting');

        if (spinner) spinner.classList.remove('hidden');
        if (submitLabel) submitLabel.textContent = submitBtn.dataset.loadingLabel || '...';
    });
}

// 8. Bordure verte quand un champ rempli est valide
function setupInputFeedback(inputs) {
    inputs.forEach((input) => {
        if (!input) return;

        function updateBorder() {
            const isValid = Boolean(input.value) && input.checkValidity();
            input.classList.toggle('!border-emerald-400', isValid);
            input.classList.toggle('!ring-4', isValid);
            input.classList.toggle('!ring-emerald-500/10', isValid);
        }

        input.addEventListener('input', updateBorder);
        input.addEventListener('blur', updateBorder);
    });
}

// Point d'entrée de la page d'accueil
function initWelcome() {
    const app = document.getElementById('welcome-app');
    if (!app) return;

    const panel = document.getElementById('login-panel');
    const overlay = document.getElementById('login-overlay');
    const openBtn = document.getElementById('get-started-btn');
    const closeBtn = document.getElementById('close-login-btn');
    const backBtn = document.getElementById('back-to-welcome');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');

    const getFocusTarget = () => (emailInput?.value ? passwordInput : emailInput);
    const handleOpen = () => openLogin(app, panel, overlay, getFocusTarget());
    const handleClose = () => closeLogin(app, panel, overlay, openBtn);

    if (openBtn) openBtn.addEventListener('click', handleOpen);
    if (closeBtn) closeBtn.addEventListener('click', handleClose);
    if (backBtn) backBtn.addEventListener('click', handleClose);
    if (overlay) overlay.addEventListener('click', handleClose);

    // Ouvre le panneau automatiquement si Laravel le demande (/login ou erreurs)
    if (app.dataset.openLogin === '1') {
        handleOpen();
    }

    setupKeyboard(app, panel, overlay, openBtn);
    setupLanguageSwitch(app);
    setupPasswordToggle(passwordInput);
    setupForgotHint();
    setupFormSubmit(app);
    setupInputFeedback([emailInput, passwordInput]);
}

initWelcome();
