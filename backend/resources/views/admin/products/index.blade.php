@extends('layouts.app')

{{-- Catalogue administrateur : $products est un paginateur, $categories alimente le filtre du formulaire GET. --}}
@section('title', 'Produits')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Catalogue</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Gestion des produits</h1>
            </div>
            <a href="{{ route('admin.products.create') }}" class="btn-primary whitespace-nowrap"><i class="fa-solid fa-plus"></i> Nouveau produit</a>
        </div>

        {{-- Filtre GET : recherche textuelle (nom, SKU, code-barres) combinée à une catégorie. --}}
        <form method="GET" action="{{ route('admin.products.index') }}" class="card flex flex-wrap gap-3 p-4">
            <input type="search" name="q" value="{{ request('q') }}" class="input-field max-w-xs" placeholder="Nom, SKU ou code-barres…">
            <select name="category_id" class="input-field max-w-xs">
                <option value="">Toutes les catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Filtrer</button>
        </form>

        {{-- Sélection multiple : __ID__ est remplacé par l'identifiant de chaque produit côté JavaScript. --}}
        <div data-bulk-bar class="hidden sticky top-20 z-20 flex-wrap items-center gap-3 rounded-2xl border border-electric/30 bg-white px-4 py-3 shadow-xl dark:bg-navy">
            <span class="text-sm font-bold text-electric"><span data-bulk-count>0</span> sélectionné(s)</span>
            <button type="button" data-bulk-delete-confirm data-bulk-delete="{{ route('admin.products.destroy', '__ID__') }}" class="hold-btn btn-danger">
                <span class="hold-fill"></span><i class="fa-solid fa-trash"></i> Supprimer
            </button>
            <button type="button" data-bulk-clear class="btn-secondary">Annuler</button>
        </div>

        {{-- data-table + data-search-target activent le filtrage instantané ; le statut est déduit de is_active. --}}
        <section class="card overflow-hidden">
            @if ($products->isEmpty())
                <x-empty-state title="Aucun produit" message="Ajoutez votre premier produit au catalogue." icon="fa-box" :route="route('admin.products.create')" label="Ajouter" />
            @else
                <div class="border-b border-line p-4 dark:border-white/10">
                    <input id="products-search" type="search" data-table-search class="input-field max-w-sm" placeholder="Filtrer ce tableau…">
                </div>
                <div class="table-wrap">
                    <table class="data-table" data-table data-search-target="#products-search">
                        <thead>
                            <tr>
                                <th><input type="checkbox" data-select-all class="h-4 w-4 accent-electric"></th>
                                <th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>État</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr data-row class="swipe-row">
                                    <td class="row-content"><input type="checkbox" data-row-check value="{{ $product->id }}" class="h-4 w-4 accent-electric"></td>
                                    <td class="row-content">
                                        <p class="font-bold">{{ $product->name }}</p>
                                        <p class="text-xs text-muted">{{ $product->sku }}</p>
                                    </td>
                                    <td class="row-content">{{ $product->category?->name ?? '—' }}</td>
                                    <td class="row-content font-bold text-electric">{{ money($product->price) }}</td>
                                    <td class="row-content">{{ $product->stock_quantity }}</td>
                                    <td class="row-content">
                                        <span class="badge {{ $product->is_active ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-500/10 text-muted' }}">
                                            {{ $product->is_active ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="row-content relative">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="text-electric" title="Modifier"><i class="fa-solid fa-pen"></i></a>
                                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Supprimer ce produit ?')">
                                                @csrf @method('DELETE')
                                                <button class="text-rose-600" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                        {{-- Actions mobiles révélées par un swipe sur la ligne. --}}
                                        <div class="swipe-actions">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-electric px-3 py-1 text-xs text-white"><i class="fa-solid fa-pen"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line p-4 dark:border-white/10">{{ $products->links() }}</div>
            @endif
        </section>
    </div>
@endsection
