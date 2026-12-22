import { get, post } from '../shared/api.js';
import { toast, setLoading } from '../shared/ui.js';
import { escapeHtml } from '../shared/utils.js';

/**
 * Interface de caisse (POS) :
 * - chargement et recherche des produits (fetch + debounce)
 * - gestion du panier (find, filter, map, reduce)
 * - enregistrement de la vente (async/await + try/catch/finally)
 */

// 1. Formater un montant en dirhams marocains (ex: 120,00 MAD)
function formatMoney(value) {
    return Number(value ?? 0).toLocaleString('fr-FR', {
        style: 'currency',
        currency: 'MAD',
        currencyDisplay: 'code',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

// 2. Calculer le sous-total, la remise et le total avec reduce()
function calculateTotals(cart, extraDiscount) {
    const subtotal = cart.reduce((sum, line) => {
        return sum + (line.price * line.quantity) - line.discount;
    }, 0);

    const discount = Math.min(Number(extraDiscount || 0), subtotal);
    const total = subtotal - discount;

    return { subtotal, discount, total };
}

// 3. Générer le HTML d'une carte produit
function buildProductCard(product) {
    const inStock = product.stock > 0;
    const badgeClass = inStock ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600';
    const badgeText = inStock ? escapeHtml(product.stock) : 'Rupture';
    const disabledAttr = inStock ? '' : 'disabled';
    const category = escapeHtml(product.category ?? 'Sans catégorie');

    return `
        <button type="button" data-add-product="${escapeHtml(product.id)}" ${disabledAttr}
            class="card group flex flex-col gap-2 p-4 text-left transition-all duration-300 hover:-translate-y-1 hover:border-electric hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50 fade-in">
            <div class="flex items-start justify-between gap-2">
                <span class="text-sm font-bold leading-tight text-navy dark:text-white">${escapeHtml(product.name)}</span>
                <span class="badge ${badgeClass}">${badgeText}</span>
            </div>
            <span class="text-xs text-muted">${category} · ${escapeHtml(product.sku)}</span>
            <span class="mt-auto text-lg font-extrabold text-electric">${formatMoney(product.price)}</span>
        </button>`;
}

// 4. Générer le HTML d'une ligne du panier
function buildCartLine(line) {
    const id = escapeHtml(line.id);

    return `
        <div class="flex items-center justify-between gap-3 border-b border-line py-3 dark:border-white/10" data-cart-line="${id}">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold">${escapeHtml(line.name)}</p>
                <p class="text-xs text-muted">${formatMoney(line.price)} / unité</p>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="h-7 w-7 rounded-lg bg-surface dark:bg-white/10" data-qty-minus="${id}">-</button>
                <span class="w-7 text-center text-sm font-bold">${escapeHtml(line.quantity)}</span>
                <button type="button" class="h-7 w-7 rounded-lg bg-surface dark:bg-white/10" data-qty-plus="${id}">+</button>
            </div>
            <span class="w-20 text-right text-sm font-bold">${formatMoney(line.price * line.quantity)}</span>
            <button type="button" class="text-rose-500 hover:text-rose-700" data-remove-line="${id}" aria-label="Supprimer">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>`;
}

// 5. Générer le HTML du reçu affiché après une vente réussie
function buildReceipt(response) {
    return `
        <div class="text-center">
            <i class="fa-solid fa-circle-check text-5xl text-emerald-500 elastic-out"></i>
            <h3 class="mt-4 text-xl font-bold">${escapeHtml(response.message)}</h3>
            <p class="mt-1 text-muted">Facture : <strong>${escapeHtml(response.sale.invoice_number)}</strong></p>
            <p class="mt-1 text-2xl font-extrabold text-electric">${formatMoney(response.sale.total)}</p>
            <div class="mt-5 flex justify-center gap-2">
                <a class="btn-primary" href="${escapeHtml(response.invoice_url)}"><i class="fa-solid fa-file-invoice"></i> Facture</a>
                <a class="btn-secondary" href="${escapeHtml(response.receipt_url)}"><i class="fa-solid fa-print"></i> Ticket</a>
            </div>
        </div>`;
}

// 6. Logique principale de la caisse
function initPos() {
    const root = document.querySelector('[data-pos]');
    if (!root) return;

    // URLs fournies par Laravel
    const searchUrl = root.dataset.searchUrl;
    const checkoutUrl = root.dataset.checkoutUrl;

    // Éléments HTML
    const grid = root.querySelector('[data-product-grid]');
    const skeleton = root.querySelector('[data-pos-skeleton]');
    const cartBody = root.querySelector('[data-cart-body]');
    const countLabel = root.querySelector('[data-cart-count]');
    const subtotalLabel = root.querySelector('[data-cart-subtotal]');
    const discountInput = root.querySelector('[data-cart-discount]');
    const totalLabel = root.querySelector('[data-cart-total]');
    const searchInput = root.querySelector('[data-pos-search]');
    const categorySelect = root.querySelector('[data-pos-category]');
    const clientSelect = root.querySelector('[data-pos-client]');
    const methodSelect = root.querySelector('[data-pos-method]');
    const checkoutButton = root.querySelector('[data-pos-checkout]');
    const emptyCart = root.querySelector('[data-cart-empty]');
    const receiptPanel = root.querySelector('[data-pos-receipt]');

    // État local de la caisse
    let catalog = [];
    let cart = [];
    let searchTimer = null;

    // Charger les produits depuis le backend
    async function loadProducts(term = '') {
        setLoading(true, 'Chargement des produits…');

        try {
            const url = new URL(searchUrl, window.location.origin);
            if (term) url.searchParams.set('q', term);

            catalog = await get(url.pathname + url.search);
            renderProducts();
        } catch (error) {
            toast(error.message, 'error');
        } finally {
            if (skeleton) skeleton.classList.add('hidden');
            setLoading(false);
        }
    }

    // Afficher la grille des produits filtrés par catégorie
    function renderProducts() {
        if (!grid) return;

        const selectedCategory = categorySelect?.value || '';
        const filtered = catalog.filter((product) => {
            return !selectedCategory || product.category === selectedCategory;
        });

        if (filtered.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full flex flex-col items-center justify-center gap-3 py-12 text-center fade-in">
                    <i class="fa-solid fa-box-open text-4xl text-muted"></i>
                    <p class="font-semibold">Aucun produit disponible</p>
                    <button type="button" class="btn-secondary" data-pos-reset>
                        <i class="fa-solid fa-rotate-right"></i> Réinitialiser
                    </button>
                </div>`;
            return;
        }

        grid.innerHTML = filtered.map(buildProductCard).join('');
    }

    // Ajouter un produit au panier
    function addToCart(productId) {
        const product = catalog.find((item) => item.id === productId);
        if (!product) return;

        if (product.stock === 0) {
            toast('Produit en rupture de stock', 'error');
            return;
        }

        const existingLine = cart.find((item) => item.id === productId);
        if (existingLine) {
            if (existingLine.quantity >= product.stock) {
                toast('Stock maximum atteint', 'error');
                return;
            }
            existingLine.quantity += 1;
        } else {
            cart.push({
                id: product.id,
                name: product.name,
                price: product.price,
                quantity: 1,
                discount: 0,
            });
        }

        toast(`${product.name} ajouté au panier`, 'success');
        renderCart();
    }

    // Augmenter ou diminuer la quantité d'une ligne
    function changeQuantity(productId, delta) {
        const line = cart.find((item) => item.id === productId);
        if (!line) return;

        const product = catalog.find((item) => item.id === productId);
        const maxStock = product ? product.stock : line.quantity;

        // Garde la quantité entre 1 et le stock disponible
        line.quantity = Math.min(Math.max(1, line.quantity + delta), maxStock);
        renderCart();
    }

    // Retirer une ligne du panier avec filter()
    function removeLine(productId) {
        cart = cart.filter((item) => item.id !== productId);
        renderCart();
    }

    // Afficher le panier et mettre à jour les totaux
    function renderCart() {
        if (!cartBody) return;

        cartBody.innerHTML = cart.map(buildCartLine).join('');

        const totalItems = cart.reduce((sum, line) => sum + line.quantity, 0);
        const totals = calculateTotals(cart, discountInput?.value);

        if (countLabel) countLabel.textContent = String(totalItems);
        if (subtotalLabel) subtotalLabel.textContent = formatMoney(totals.subtotal);
        if (totalLabel) totalLabel.textContent = formatMoney(totals.total);
        if (checkoutButton) checkoutButton.disabled = cart.length === 0;
        if (emptyCart) emptyCart.classList.toggle('hidden', cart.length !== 0);
    }

    // Envoyer la vente au backend
    async function checkout() {
        if (cart.length === 0) {
            toast('Le panier est vide', 'error');
            return;
        }

        setLoading(true, 'Enregistrement de la vente…');

        try {
            // map() avec ({ }) pour transformer chaque ligne en objet attendu par Laravel
            const payload = {
                items: cart.map((line) => ({
                    product_id: line.id,
                    quantity: line.quantity,
                    discount: line.discount,
                })),
                client_id: clientSelect?.value || null,
                discount: Number(discountInput?.value || 0),
                payment_method: methodSelect?.value || 'cash',
            };

            const response = await post(checkoutUrl, payload);

            if (receiptPanel) {
                receiptPanel.innerHTML = buildReceipt(response);
                receiptPanel.classList.remove('hidden');
            }

            // Vider le panier et recharger les stocks à jour
            cart = [];
            renderCart();
            if (discountInput) discountInput.value = '';
            toast(response.message, 'success');
            await loadProducts();
        } catch (error) {
            const validationMessage = error.errors ? Object.values(error.errors)[0]?.[0] : null;
            toast(validationMessage || error.message, 'error');
        } finally {
            setLoading(false);
        }
    }

    // Clics dans la grille produits (délégation d'événements)
    if (grid) {
        grid.addEventListener('click', (event) => {
            if (event.target.closest('[data-pos-reset]')) {
                if (searchInput) searchInput.value = '';
                loadProducts();
                return;
            }

            const addButton = event.target.closest('[data-add-product]');
            if (addButton) {
                addToCart(Number(addButton.dataset.addProduct));
            }
        });
    }

    // Clics dans le panier (délégation d'événements)
    if (cartBody) {
        cartBody.addEventListener('click', (event) => {
            const minusButton = event.target.closest('[data-qty-minus]');
            if (minusButton) {
                changeQuantity(Number(minusButton.dataset.qtyMinus), -1);
                return;
            }

            const plusButton = event.target.closest('[data-qty-plus]');
            if (plusButton) {
                changeQuantity(Number(plusButton.dataset.qtyPlus), 1);
                return;
            }

            const removeButton = event.target.closest('[data-remove-line]');
            if (removeButton) {
                removeLine(Number(removeButton.dataset.removeLine));
            }
        });
    }

    // Recherche avec debounce (attend 220ms après la dernière frappe)
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                loadProducts(searchInput.value.trim());
            }, 220);
        });

        // Touche Entrée : ajoute directement si code-barres, SKU ou nom exact
        searchInput.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;
            event.preventDefault();

            const term = searchInput.value.trim().toLowerCase();
            const match = catalog.find((product) => {
                return product.barcode === term
                    || product.sku.toLowerCase() === term
                    || product.name.toLowerCase() === term;
            });

            if (match) {
                addToCart(match.id);
            } else {
                loadProducts(term);
            }
        });
    }

    if (categorySelect) categorySelect.addEventListener('change', renderProducts);
    if (discountInput) discountInput.addEventListener('input', renderCart);
    if (checkoutButton) checkoutButton.addEventListener('click', checkout);

    // Chargement initial des produits
    loadProducts();
}

document.addEventListener('DOMContentLoaded', initPos);
