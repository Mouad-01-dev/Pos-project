import { countUp, prefersReducedMotion } from '../shared/utils.js';

/**
 * Animations du tableau de bord admin :
 * - compteurs qui montent progressivement
 * - barres de progression
 */

// 1. Remplir une barre de progression de 0% jusqu'à sa valeur data-progress
function fillProgressBar(bar) {
    const rawValue = Number(bar.dataset.progress || 0);
    const percent = Math.max(0, Math.min(100, rawValue)); // reste entre 0 et 100

    if (prefersReducedMotion()) {
        bar.style.transition = 'none';
        bar.style.width = `${percent}%`;
        return;
    }

    // Deux frames pour que le navigateur applique la transition CSS depuis 0%
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            bar.style.width = `${percent}%`;
        });
    });
}

// 2. Lancer toutes les animations du dashboard
function initDashboard() {
    document.querySelectorAll('.stat-count[data-count]').forEach((element) => {
        countUp(element, {
            target: Number(element.dataset.count || 0),
            decimals: Number(element.dataset.decimals || 0),
            prefix: element.dataset.prefix || '',
            suffix: element.dataset.suffix || '',
            duration: 950,
        });
    });

    document.querySelectorAll('[data-progress]').forEach(fillProgressBar);
}

// 3. Démarrer dès que la page HTML est prête
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboard, { once: true });
} else {
    initDashboard();
}
