import { toast } from '../shared/ui.js';

/**
 * Graphique des ventes (rendu côté serveur par Laravel) :
 * - infobulle qui suit la souris ou le focus clavier
 * - changement de période (7 / 14 / 30 jours) avec fetch
 */

// 1. Trouver l'élément infobulle à l'intérieur du conteneur du graphique
function getTooltip(container) {
    return container.querySelector('.chart-tooltip');
}

// 2. Placer l'infobulle sans sortir des limites du graphique
function positionTooltip(container, origin) {
    const tooltip = getTooltip(container);
    if (!tooltip || tooltip.hidden) return;

    const containerRect = container.getBoundingClientRect();
    let x;
    let y;

    if (typeof origin.clientX === 'number') {
        // Position de la souris
        x = origin.clientX - containerRect.left;
        y = origin.clientY - containerRect.top - 12;
    } else {
        // Position de l'élément focalisé au clavier
        const targetRect = origin.getBoundingClientRect();
        x = targetRect.left + targetRect.width / 2 - containerRect.left;
        y = targetRect.top - containerRect.top - 12;
    }

    const maxX = Math.max(8, containerRect.width - tooltip.offsetWidth - 8);
    const clampedX = Math.max(8, Math.min(maxX, x));
    const clampedY = Math.max(8, y - tooltip.offsetHeight);

    tooltip.style.left = `${clampedX}px`;
    tooltip.style.top = `${clampedY}px`;
}

function showTooltip(container, target, event) {
    const tooltip = getTooltip(container);
    if (!tooltip || !target.dataset.tooltip) return;

    tooltip.textContent = target.dataset.tooltip;
    tooltip.hidden = false;
    positionTooltip(container, event || target);
}

function hideTooltip(container) {
    const tooltip = getTooltip(container);
    if (tooltip) tooltip.hidden = true;
}

// 3. Brancher les événements souris et clavier pour les infobulles
function bindTooltips(container) {
    container.addEventListener('pointerover', (event) => {
        const target = event.target.closest?.('[data-tooltip]');
        if (target) showTooltip(container, target, event);
    });

    container.addEventListener('pointermove', (event) => {
        if (event.target.closest?.('[data-tooltip]')) {
            positionTooltip(container, event);
        }
    });

    container.addEventListener('pointerout', (event) => {
        if (event.target.closest?.('[data-tooltip]')) {
            hideTooltip(container);
        }
    });

    container.addEventListener('focusin', (event) => {
        const target = event.target.closest?.('[data-tooltip]');
        if (target) showTooltip(container, target, null);
    });

    container.addEventListener('focusout', () => hideTooltip(container));
}

// 4. Charger le nouveau graphique HTML pour la période choisie (7, 14 ou 30 jours)
async function loadChartPeriod(container, days) {
    const allowedDays = [7, 14, 30];
    const currentDays = Number(container.dataset.range);

    if (!allowedDays.includes(days) || days === currentDays) return;
    if (!container.dataset.chartUrl) return;

    const url = new URL(container.dataset.chartUrl, window.location.href);
    url.searchParams.set('days', String(days));

    hideTooltip(container);
    container.classList.add('is-loading');
    container.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        // Si la session a expiré, Laravel redirige vers la page de connexion
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }

        if (!response.ok) {
            throw new Error('Impossible de charger le graphique.');
        }

        // Remplace l'ancien graphique par le HTML renvoyé par le serveur
        container.innerHTML = await response.text();
        container.dataset.range = String(days);
        container.dispatchEvent(new Event('sellio:loaded'));
    } catch (error) {
        toast(error.message, 'error');
    } finally {
        container.classList.remove('is-loading');
        container.removeAttribute('aria-busy');
    }
}

// 5. Initialiser tous les graphiques de la page
function initCharts() {
    document.querySelectorAll('[data-chart-url]').forEach((container) => {
        bindTooltips(container);

        container.addEventListener('click', (event) => {
            const button = event.target.closest?.('[data-chart-days]');
            if (!button || !container.contains(button)) return;

            const days = Number(button.dataset.chartDays);
            loadChartPeriod(container, days);
        });

        container.dispatchEvent(new Event('sellio:loaded'));
    });
}

document.addEventListener('DOMContentLoaded', initCharts);
