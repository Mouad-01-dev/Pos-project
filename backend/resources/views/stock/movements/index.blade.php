@extends('layouts.app')

@section('title', 'Mouvements de stock')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Traçabilité</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Historique des mouvements</h1>
            </div>
            <a href="{{ route('stock.movements.create') }}" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Nouveau mouvement
            </a>
        </div>

        <form method="GET" action="{{ route('stock.movements.index') }}" class="card flex flex-wrap gap-3 p-4">
            <select name="type" class="input-field max-w-xs">
                <option value="">Tous les types</option>
                @foreach (['in' => 'Entrées', 'out' => 'Sorties', 'adjustment' => 'Ajustements'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="product_id" class="input-field max-w-xs">
                <option value="">Tous les produits</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
            <button class="btn-secondary"><i class="fa-solid fa-filter"></i> Filtrer</button>
        </form>

        <section class="card overflow-hidden">
            @if ($movements->isEmpty())
                <x-empty-state title="Aucun mouvement" message="Les entrées et sorties apparaîtront ici." icon="fa-arrow-right-arrow-left" :route="route('stock.movements.create')" label="Créer un mouvement" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Produit</th><th>Type</th><th>Quantité</th><th>Avant</th><th>Après</th><th>Motif</th><th>Utilisateur</th><th>Date</th></tr></thead>
                        <tbody>
                            @foreach ($movements as $movement)
                                <tr data-row>
                                    <td class="font-bold">{{ $movement->product?->name }}</td>
                                    <td>
                                        <span class="badge {{ $movement->type === 'in' ? 'bg-emerald-500/10 text-emerald-600' : ($movement->type === 'out' ? 'bg-rose-500/10 text-rose-600' : 'bg-electric/10 text-electric') }}">
                                            {{ strtoupper($movement->type) }}
                                        </span>
                                    </td>
                                    <td class="font-bold">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                                    <td class="text-muted">{{ $movement->previous_stock }}</td>
                                    <td class="font-bold">{{ $movement->new_stock }}</td>
                                    <td class="text-muted">{{ $movement->reason ?? '—' }}</td>
                                    <td>{{ $movement->user?->name ?? 'Système' }}</td>
                                    <td class="text-muted">{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line p-4 dark:border-white/10">{{ $movements->links() }}</div>
            @endif
        </section>
    </div>
@endsection
