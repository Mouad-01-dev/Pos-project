/**
 * Recherche locale instantanée dans les tableaux [data-table].
 * Utilisé par tous les acteurs : admin, caissier, stock et client.
 */

// 1. Récupérer toutes les lignes de données du tableau
function getTableRows(table) {
    return Array.from(table.querySelectorAll('tbody tr[data-row]'));
}

// 2. Afficher le message "aucun résultat" si toutes les lignes sont masquées
function updateEmptyState(table) {
    const emptyBox = document.querySelector('[data-empty-state]');
    if (!emptyBox) return;

    const rows = getTableRows(table);
    const hasVisibleRow = rows.some((row) => !row.classList.contains('hidden'));

    emptyBox.classList.toggle('hidden', hasVisibleRow);
    emptyBox.classList.toggle('fade-in', !hasVisibleRow);
}

// 3. Brancher la recherche en direct sur un tableau
function initTableSearch(table) {
    const searchSelector = table.dataset.searchTarget || '[data-table-search]';
    const searchInput = document.querySelector(searchSelector);

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.trim().toLowerCase();

            getTableRows(table).forEach((row) => {
                const matches = term === '' || row.textContent.toLowerCase().includes(term);
                row.classList.toggle('hidden', !matches);
            });

            updateEmptyState(table);
        });
    }

    updateEmptyState(table);
}

// 4. Activer la recherche sur tous les tableaux quand la page est prête
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-table]').forEach(initTableSearch);
});
