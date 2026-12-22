@extends('layouts.app')

@section('title', 'Caisse POS')

@section('content')
    <div data-pos
         data-search-url="{{ route('cashier.pos.search') }}"
         data-checkout-url="{{ route('cashier.pos.checkout') }}"
         class="grid gap-6 xl:grid-cols-[1fr_380px]">

        <section class="space-y-4">
            <div class="card p-4">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-muted"></i>
                        <input type="search" data-pos-search class="input-field input-with-icon" placeholder="Rechercher un nom, SKU ou scanner un code-barres…">
                    </div>
                    <select data-pos-category class="input-field sm:max-w-52">
                        <option value="">Toutes catégories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->name }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="mt-2 text-xs text-muted"><i class="fa-solid fa-barcode mr-1"></i> Le lecteur de code-barres peut valider avec Entrée.</p>
            </div>

            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-navy dark:text-white">Produits disponibles</h2>
                <span class="badge bg-electric/10 text-electric">{{ $products->count() }} produits</span>
            </div>

            <x-skeleton lines="6" data-pos-skeleton />

            <div data-product-grid class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"></div>
        </section>

        <aside class="card sticky top-24 flex h-fit flex-col p-5">
            <div class="flex items-center justify-between border-b border-line pb-4 dark:border-white/10">
                <h2 class="text-lg font-extrabold">Panier</h2>
                <span class="badge bg-electric/10 text-electric"><span data-cart-count>0</span> articles</span>
            </div>

            <div data-cart-body class="max-h-72 flex-1 overflow-y-auto py-2"></div>

            <div data-cart-empty class="py-8 text-center">
                <i class="fa-solid fa-basket-shopping text-4xl text-muted"></i>
                <p class="mt-2 text-sm text-muted">Votre panier est vide</p>
            </div>

            <div class="space-y-3 border-t border-line pt-4 dark:border-white/10">
                <div>
                    <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-muted">Client</label>
                    <select data-pos-client class="input-field">
                        <option value="">Client anonyme</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-muted">Remise</label>
                        <input type="number" min="0" value="0" data-cart-discount class="input-field">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-muted">Paiement</label>
                        <select data-pos-method class="input-field">
                            <option value="cash">Espèces</option>
                            <option value="card">Carte</option>
                            <option value="mobile">Mobile</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-between text-sm text-muted"><span>Sous-total</span><span data-cart-subtotal>0 MAD</span></div>
                <div class="flex justify-between border-t border-line pt-3 text-xl font-black text-electric dark:border-white/10">
                    <span>Total</span><span data-cart-total>0 MAD</span>
                </div>

                <button type="button" data-pos-checkout disabled class="btn-primary w-full py-3 text-base">
                    <i class="fa-solid fa-check-double"></i> Valider la vente
                </button>
            </div>

            <div data-pos-receipt class="hidden mt-4 rounded-2xl border border-emerald-300 bg-emerald-50 p-4 text-navy dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-white"></div>
        </aside>
    </div>
@endsection
