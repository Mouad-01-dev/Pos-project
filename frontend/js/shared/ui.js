import { escapeHtml } from './utils.js';

/**
 * Interactions globales présentes sur toutes les pages de l'application.
 */

// Couleurs et icônes selon le type de notification toast
const TOAST_STYLES = {
    success: { bg: 'bg-emerald-600', icon: 'fa-circle-check' },
    error: { bg: 'bg-rose-600', icon: 'fa-circle-exclamation' },
    info: { bg: 'bg-electric', icon: 'fa-circle-info' },
};

// 1. Thème clair / sombre (sauvegardé dans localStorage)
function applyTheme(theme) {
    const isDark = theme === 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('sellio-theme', theme);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const icon = button.querySelector('i');
        if (icon) {
            icon.className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        }
        button.setAttribute('aria-label', isDark ? 'Mode clair' : 'Mode sombre');
    });
}

function initTheme() {
    const savedTheme = localStorage.getItem('sellio-theme');
    const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const initialTheme = savedTheme || (systemPrefersDark ? 'dark' : 'light');
    applyTheme(initialTheme);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            applyTheme(currentTheme === 'dark' ? 'light' : 'dark');
        });
    });
}

// 2. Notifications toast (messages temporaires en bas à droite)
function dismissToast(node) {
    if (!node || node.classList.contains('toast-leaving')) return;

    node.classList.add('toast-leaving');
    setTimeout(() => node.remove(), 280);
}

export function toast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const style = TOAST_STYLES[type] || TOAST_STYLES.info;
    const node = document.createElement('div');
    node.className = `toast-item flex w-full max-w-sm items-start gap-3 rounded-2xl px-4 py-3 text-white shadow-2xl ${style.bg}`;
    node.innerHTML = `
        <i class="fa-solid ${style.icon} mt-0.5"></i>
        <span class="flex-1 text-sm font-medium">${escapeHtml(message)}</span>
        <button type="button" class="opacity-70 hover:opacity-100" aria-label="Fermer">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <span class="progress-fill absolute bottom-0 left-0 h-1 w-full bg-white/50"></span>
    `;

    node.querySelector('button').addEventListener('click', () => dismissToast(node));
    container.appendChild(node);

    // Lance la barre de décompte visuelle
    requestAnimationFrame(() => {
        const bar = node.querySelector('.progress-fill');
        if (bar) bar.style.width = '0%';
    });

    // Fermeture automatique après 4,2 secondes
    setTimeout(() => dismissToast(node), 4200);
}

// 3. Écran de chargement global
export function setLoading(visible, label = 'Traitement en cours…') {
    const overlay = document.getElementById('loading-overlay');
    if (!overlay) return;

    const text = overlay.querySelector('[data-loading-label]');
    if (text) text.textContent = label;

    overlay.classList.toggle('opacity-0', !visible);
    overlay.classList.toggle('pointer-events-none', !visible);
}

// 4. Convertir les messages flash Laravel (session) en toasts
function initFlashMessages() {
    document.querySelectorAll('[data-flash]').forEach((node) => {
        toast(node.dataset.message || '', node.dataset.flash || 'success');
        node.remove();
    });
}

// 5. Retour visuel simple sur les champs marqués [data-validate]
function initInputFeedback() {
    document.querySelectorAll('[data-validate]').forEach((input) => {
        function checkInput() {
            const value = input.value.trim();
            const isRequired = input.hasAttribute('required');
            const isValid = !isRequired || value.length > 0;

            input.classList.toggle('is-valid', isValid && value.length > 0);
            input.classList.toggle('is-invalid', !isValid);
        }

        input.addEventListener('blur', checkInput);
        input.addEventListener('input', checkInput);
    });
}

// 6. Ajouter un bouton œil pour afficher / masquer les mots de passe
function initPasswordToggles() {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        // Ignore les champs déjà préparés (ex: page welcome)
        if (input.dataset.passwordReady) return;

        // Crée un conteneur relatif autour du champ
        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        input.classList.add('password-input');

        // Crée le bouton œil
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle';
        button.setAttribute('aria-label', 'Afficher le mot de passe');
        button.setAttribute('aria-pressed', 'false');
        button.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i>';
        wrapper.appendChild(button);
        input.dataset.passwordReady = 'true';

        button.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            button.innerHTML = `<i class="fa-solid ${showPassword ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
            input.focus();
        });
    });
}

// 7. Menu latéral mobile (ouvrir / fermer)
function initSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    if (!sidebar || !backdrop) return;

    function setSidebarOpen(isOpen) {
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        sidebar.classList.toggle('translate-x-0', isOpen);
        backdrop.classList.toggle('opacity-0', !isOpen);
        backdrop.classList.toggle('pointer-events-none', !isOpen);
        backdrop.classList.toggle('opacity-100', isOpen);
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => setSidebarOpen(true));
    });
    document.querySelectorAll('[data-sidebar-close]').forEach((btn) => {
        btn.addEventListener('click', () => setSidebarOpen(false));
    });
    backdrop.addEventListener('click', () => setSidebarOpen(false));
}

// 8. Menus déroulants (dropdowns)
function initDropdowns() {
    document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation(); // évite la fermeture immédiate par document
            const panel = document.querySelector(toggle.dataset.dropdownToggle);
            if (panel) panel.classList.toggle('hidden');
        });
    });

    // Clic n'importe où ailleurs → ferme tous les dropdowns
    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-panel]').forEach((panel) => {
            panel.classList.add('hidden');
        });
    });
}

// 9. Fenêtres modales (ouvrir / fermer)
function initModals() {
    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = document.querySelector(button.dataset.modalOpen);
            if (modal) modal.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = button.closest('[data-modal]');
            if (modal) modal.classList.add('hidden');
        });
    });
}

// 10. Masquer le skeleton quand l'événement personnalisé "sellio:loaded" arrive
function initSkeletons() {
    document.querySelectorAll('[data-skeleton-for]').forEach((skeleton) => {
        const target = document.querySelector(skeleton.dataset.skeletonFor);
        if (!target) return;

        target.addEventListener('sellio:loaded', () => {
            skeleton.classList.add('opacity-0');
            setTimeout(() => skeleton.remove(), 400);
            target.classList.remove('hidden');
            target.classList.add('fade-in');
        }, { once: true });
    });
}

// 11. Barre d'actions flottante qui se cache au scroll vers le bas
function initFloatingToolbar() {
    const toolbar = document.querySelector('.floating-toolbar');
    if (!toolbar) return;

    let lastScrollY = window.scrollY;
    window.addEventListener('scroll', () => {
        const currentScrollY = window.scrollY;
        const goingDown = currentScrollY > lastScrollY && currentScrollY > 180;
        toolbar.classList.toggle('is-hidden', goingDown);
        lastScrollY = currentScrollY;
    }, { passive: true });
}

// 12. Glissement gauche/droite sur les lignes (mobile)
function initSwipeActions() {
    let startX = 0;

    document.addEventListener('touchstart', (event) => {
        if (event.target.closest('.swipe-row')) {
            startX = event.touches[0].clientX;
        }
    }, { passive: true });

    document.addEventListener('touchend', (event) => {
        const row = event.target.closest('.swipe-row');
        if (!row) return;

        const endX = event.changedTouches[0]?.clientX ?? startX;
        const distance = endX - startX;

        if (distance < -45) row.classList.add('row-swiped');
        if (distance > 45) row.classList.remove('row-swiped');
    }, { passive: true });
}

// 13. Petit effet rebond en haut / en bas de page (mobile)
function initElasticScroll() {
    let startY = 0;

    document.addEventListener('touchstart', (event) => {
        startY = event.touches[0]?.clientY ?? 0;
    }, { passive: true });

    document.addEventListener('touchmove', (event) => {
        const currentY = event.touches[0]?.clientY ?? 0;
        const atTop = window.scrollY === 0 && currentY > startY;
        const atBottom = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight && currentY < startY;

        if (atTop) {
            document.body.style.transform = 'translateY(6px)';
        } else if (atBottom) {
            document.body.style.transform = 'translateY(-6px)';
        } else {
            document.body.style.transform = '';
        }
    }, { passive: true });

    document.addEventListener('touchend', () => {
        document.body.style.transition = 'transform 320ms cubic-bezier(0.34, 1.56, 0.64, 1)';
        document.body.style.transform = '';
        setTimeout(() => {
            document.body.style.transition = '';
        }, 340);
    }, { passive: true });
}

// Lancement de toutes les fonctionnalités globales au chargement du DOM
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initFlashMessages();
    initInputFeedback();
    initPasswordToggles();
    initSidebar();
    initDropdowns();
    initModals();
    initSkeletons();
    initFloatingToolbar();
    initSwipeActions();
    initElasticScroll();
});
