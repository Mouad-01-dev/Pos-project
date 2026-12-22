import { remove } from '../shared/api.js';
import { toast, setLoading } from '../shared/ui.js';

/**
 * Sélection multiple et suppression groupée (pages admin : produits et utilisateurs).
 */

// 1. Afficher / cacher la barre d'actions groupées selon les cases cochées
function updateBulkBar(table) {
    const selectedCount = table.querySelectorAll('[data-row-check]:checked').length;
    const bulkBar = document.querySelector('[data-bulk-bar]');
    const countLabel = document.querySelector('[data-bulk-count]');

    if (countLabel) countLabel.textContent = String(selectedCount);
    if (bulkBar) bulkBar.classList.toggle('hidden', selectedCount === 0);
}

// 2. Brancher les cases à cocher d'un tableau
function initBulkSelection(table) {
    const rowChecks = table.querySelectorAll('[data-row-check]');
    const selectAll = table.querySelector('[data-select-all]');

    if (rowChecks.length === 0) return;

    rowChecks.forEach((checkbox) => {
        checkbox.addEventListener('change', () => updateBulkBar(table));
    });

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            rowChecks.forEach((checkbox) => {
                checkbox.checked = selectAll.checked;
            });
            updateBulkBar(table);
        });
    }
}

// 3. Supprimer plusieurs éléments en parallèle avec Promise.allSettled
async function bulkDelete(button) {
    const checked = document.querySelectorAll('[data-row-check]:checked');
    const selectedIds = Array.from(checked).map((checkbox) => checkbox.value);
    if (selectedIds.length === 0) return;

    setLoading(true, 'Suppression groupée…');

    const urlTemplate = button.dataset.bulkDelete;
    const requests = selectedIds.map((id) => {
        const url = urlTemplate.replace('__ID__', id);
        return remove(url);
    });

    const results = await Promise.allSettled(requests);
    const successCount = results.filter((result) => result.status === 'fulfilled').length;

    setLoading(false);

    const status = successCount === selectedIds.length ? 'success' : 'error';
    toast(`${successCount}/${selectedIds.length} élément(s) supprimé(s)`, status);

    if (successCount > 0) {
        setTimeout(() => window.location.reload(), 800);
    }
}

// 4. Délégation des clics pour supprimer ou annuler la sélection
document.addEventListener('click', (event) => {
    const deleteButton = event.target.closest('[data-bulk-delete-confirm]');
    if (deleteButton) {
        bulkDelete(deleteButton);
        return;
    }

    const clearButton = event.target.closest('[data-bulk-clear]');
    if (clearButton) {
        document.querySelectorAll('[data-row-check]:checked').forEach((checkbox) => {
            checkbox.checked = false;
        });
        document.querySelectorAll('table[data-table]').forEach(updateBulkBar);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-table]').forEach(initBulkSelection);
});
