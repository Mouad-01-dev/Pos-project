@extends('layouts.app')

@section('title', 'Produits stock')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Inventaire</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Gestion des produits</h1>
            </div>
            <a href="{{ route('stock.products.create') }}" class="btn-primary"><i class="fa-solid fa-plus"></i> Nouveau produit</a>
        </div>

        <form method="GET" action="{{ route('stock.products.index') }}" class="card flex flex-wrap gap-3 p-4">
            <input type="search" name="q" value="{{ request('q') }}" class="input-field max-w-xs" placeholder="Nom ou SKU…">
            <select name="category_id" class="input-field max-w-xs">
                <option value="">Toutes les catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Filtrer</button>
        </form>

        <section class="card overflow-hidden">
            @if ($products->isEmpty())
                <x-empty-state title="Aucun produit" message="Ajoutez un produit pour démarrer l'inventaire." icon="fa-box" :route="route('stock.products.create')" label="Ajouter" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead>
                            <tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>État</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr data-row class="swipe-row">
                                    <td class="row-content">
                                        <p class="font-bold">{{ $product->name }}</p>
                                        <p class="text-xs text-muted">{{ $product->sku }}</p>
                                    </td>
                                    <td class="row-content">{{ $product->category?->name ?? '—' }}</td>
                                    <td class="row-content font-bold text-electric">{{ money($product->price) }}</td>
                                    <td class="row-content">
                                        <span class="badge {{ $product->stock_quantity == 0 ? 'bg-rose-500/10 text-rose-600' : ($product->stock_quantity <= $product->alert_threshold ? 'bg-amber-500/10 text-amber-600' : 'bg-emerald-500/10 text-emerald-600') }}">
                                            {{ $product->stock_quantity }}
                                        </span>
                                    </td>
                                    <td class="row-content">
                                        <span class="badge {{ $product->is_active ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-500/10 text-muted' }}">
                                            {{ $product->is_active ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="row-content relative">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('stock.products.edit', $product) }}" class="text-electric" title="Modifier"><i class="fa-solid fa-pen"></i></a>
                                            <a href="{{ route('stock.movements.create', ['product_id' => $product->id]) }}" class="text-emerald-600" title="Mouvement"><i class="fa-solid fa-arrow-right-arrow-left"></i></a>
                                            <form method="POST" action="{{ route('stock.products.destroy', $product) }}" onsubmit="return confirm('Supprimer ce produit ?')">
                                                @csrf @method('DELETE')
                                                <button class="text-rose-600" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    <div class="swipe-actions">
                                        <a href="{{ route('stock.products.edit', $product) }}" class="rounded-lg bg-electric px-3 py-1 text-xs text-white"><i class="fa-solid fa-pen"></i></a>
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
