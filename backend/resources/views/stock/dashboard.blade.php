@extends('layouts.app')

@section('title', 'Espace stock')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Inventaire en temps réel</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Bonjour, {{ auth()->user()->name }}</h1>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('stock.movements.create') }}" class="btn-secondary">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i> Nouveau mouvement
                </a>
                <a href="{{ route('stock.products.create') }}" class="btn-primary">
                    <i class="fa-solid fa-plus"></i> Nouveau produit
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Produits" :value="$products" icon="fa-box" tone="blue" :url="route('stock.products.index')" />
            <x-stat-card label="Valeur du stock" :value="money($value)" icon="fa-coins" tone="green" />
            <x-stat-card label="En stock" :value="$available" icon="fa-circle-check" tone="navy" />
            <x-stat-card label="Alertes" :value="$lowStock + $outOfStock" icon="fa-triangle-exclamation" tone="amber" :url="route('stock.alerts.index')" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="card p-6 xl:col-span-2">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-navy dark:text-white">Produits à surveiller</h2>
                    <a href="{{ route('stock.alerts.index') }}" class="text-sm font-bold text-electric">Tout voir</a>
                </div>

                @if ($alerts->isEmpty())
                    <x-empty-state title="Aucune alerte" message="Tous les niveaux de stock sont normaux." icon="fa-circle-check" />
                @else
                    <ul class="space-y-3">
                        @foreach ($alerts as $product)
                            <li class="flex items-center gap-4 rounded-xl border border-line p-3 fade-in dark:border-white/10" style="animation-delay: {{ $loop->index * 50 }}ms">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $product->stock_quantity == 0 ? 'bg-rose-500/10 text-rose-600' : 'bg-amber-500/10 text-amber-600' }}">
                                    <i class="fa-solid {{ $product->stock_quantity == 0 ? 'fa-circle-exclamation' : 'fa-triangle-exclamation' }}"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold">{{ $product->name }}</p>
                                    <p class="text-xs text-muted">{{ $product->category?->name ?? '—' }}</p>
                                </div>
                                <span class="badge {{ $product->stock_quantity == 0 ? 'bg-rose-500/10 text-rose-600' : 'bg-amber-500/10 text-amber-600' }}">
                                    {{ $product->stock_quantity }} / {{ $product->alert_threshold }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card p-6">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-navy dark:text-white">Derniers mouvements</h2>
                    <a href="{{ route('stock.movements.index') }}" class="text-sm font-bold text-electric">Historique</a>
                </div>

                @if ($movements->isEmpty())
                    <x-empty-state title="Aucun mouvement" message="Les entrées et sorties apparaîtront ici." icon="fa-arrow-right-arrow-left" />
                @else
                    <ul class="space-y-4">
                        @foreach ($movements as $movement)
                            <li class="flex gap-3 fade-in" style="animation-delay: {{ $loop->index * 40 }}ms">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $movement->type === 'in' ? 'bg-emerald-500/10 text-emerald-600' : ($movement->type === 'out' ? 'bg-rose-500/10 text-rose-600' : 'bg-electric/10 text-electric') }}">
                                    <i class="fa-solid {{ $movement->type === 'in' ? 'fa-arrow-down' : ($movement->type === 'out' ? 'fa-arrow-up' : 'fa-sliders') }}"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold">{{ $movement->product?->name }}</p>
                                    <p class="text-xs text-muted">
                                        {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }} · {{ $movement->user?->name ?? 'Système' }}
                                    </p>
                                    <p class="text-[10px] text-muted">{{ $movement->created_at?->diffForHumans() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
