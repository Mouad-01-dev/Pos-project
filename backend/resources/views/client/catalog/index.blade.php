@extends('layouts.app')

@section('title', 'Catalogue')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-sm font-semibold text-electric">Nos produits</p>
            <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Catalogue SELLIO</h1>
            <p class="mt-1 text-sm text-muted">Découvrez nos produits disponibles à la vente.</p>
        </div>

        <form method="GET" action="{{ route('client.catalog.index') }}" class="card flex flex-wrap gap-3 p-4">
            <input type="search" name="q" value="{{ request('q') }}" class="input-field max-w-sm" placeholder="Rechercher un produit…">
            <select name="category_id" class="input-field max-w-xs">
                <option value="">Toutes les catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
        </form>

        @if ($products->isEmpty())
            <div class="card"><x-empty-state title="Aucun produit" message="Aucun produit ne correspond à votre recherche." icon="fa-store" /></div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    <a href="{{ route('client.catalog.show', $product) }}"
                       class="card group flex flex-col overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:border-electric hover:shadow-xl fade-in"
                       style="animation-delay: {{ $loop->index * 40 }}ms">
                        <div class="flex h-32 items-center justify-center bg-gradient-to-br from-navy/5 to-electric/10 dark:from-white/5 dark:to-electric/10">
                            @if ($product->image)
                                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                            @else
                                <i class="fa-solid fa-box text-4xl text-electric/40 transition-transform duration-300 group-hover:scale-110"></i>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <span class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $product->category?->name ?? 'Divers' }}</span>
                            <h3 class="mt-1 line-clamp-2 font-bold text-navy dark:text-white">{{ $product->name }}</h3>
                            <div class="mt-auto flex items-center justify-between pt-4">
                                <span class="text-lg font-black text-electric">{{ money($product->price) }}</span>
                                <span class="badge {{ $product->stock_quantity > 0 ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600' }}">
                                    {{ $product->stock_quantity > 0 ? 'Disponible' : 'Épuisé' }}
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="card p-4">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
