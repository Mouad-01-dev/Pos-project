/**
 * Fonctions utilitaires partagées par les autres fichiers JS.
 */

// 1. Protéger un texte avant de l'insérer dans innerHTML (évite les failles XSS)
export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

// 2. Savoir si l'utilisateur préfère réduire les animations (accessibilité)
export function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

// 3. Animer un nombre de "start" jusqu'à "target"
export function countUp(element, options = {}) {
    const start = options.start ?? 0;
    const target = options.target ?? 0;
    const decimals = options.decimals ?? 0;
    const prefix = options.prefix ?? '';
    const suffix = options.suffix ?? '';
    const duration = options.duration ?? 900;

    // Formate le nombre selon le style français (ex: 1 250,50)
    const formatter = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

    function showValue(value) {
        element.textContent = `${prefix}${formatter.format(value)}${suffix}`;
    }

    // Si l'utilisateur désactive les animations, on affiche directement la valeur finale
    if (prefersReducedMotion()) {
        showValue(target);
        return;
    }

    const startTime = performance.now();
    showValue(start);

    // Fonction appelée à chaque image d'écran (~60 fois/seconde)
    function animate(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1); // entre 0 et 1
        const smooth = 1 - Math.pow(1 - progress, 3);     // ralentit à la fin

        showValue(start + (target - start) * smooth);

        if (progress < 1) {
            requestAnimationFrame(animate);
        } else {
            showValue(target);
        }
    }

    requestAnimationFrame(animate);
}
