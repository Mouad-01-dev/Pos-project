@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <a href="{{ route('client.catalog.index') }}" class="text-sm font-semibold text-muted hover:text-electric">
            <i class="fa-solid fa-arrow-left mr-2"></i> Retour au catalogue
        </a>

        <section class="card overflow-hidden">
            <div class="flex h-64 items-center justify-center bg-gradient-to-br from-navy/5 to-electric/10 dark:from-white/5 dark:to-electric/10">
                @if ($product->image)
                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                @else
                    <i class="fa-solid fa-box text-7xl text-electric/30"></i>
                @endif
            </div>

            <div class="p-6 sm:p-8">
                <span class="badge bg-electric/10 text-electric">{{ $product->category?->name ?? 'Divers' }}</span>
                <h1 class="mt-3 text-3xl font-black text-navy dark:text-white">{{ $product->name }}</h1>
                <p class="mt-1 text-xs text-muted">Référence : {{ $product->sku }}</p>

                <p class="mt-5 leading-relaxed text-muted">
                    {{ $product->description ?? 'Aucune description disponible pour ce produit.' }}
                </p>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6 dark:border-white/10">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-muted">Prix de vente</p>
                        <p class="text-3xl font-black text-electric">{{ money($product->price) }}</p>
                    </div>
                    <span class="badge {{ $product->stock_quantity > 0 ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600' }} text-sm">
                        <i class="fa-solid {{ $product->stock_quantity > 0 ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                        {{ $product->stock_quantity > 0 ? $product->stock_quantity.' en stock' : 'Produit épuisé' }}
                    </span>
                </div>

                <div class="mt-6 rounded-xl bg-surface p-4 text-sm text-muted dark:bg-white/5">
                    <i class="fa-solid fa-circle-info mr-2 text-electric"></i>
                    Pour acheter ce produit, adressez-vous à notre caisse ou contactez-nous.
                </div>
            </div>
        </section>
    </div>
@endsection
