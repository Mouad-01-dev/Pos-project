@extends('layouts.app')

@section('title', 'Alertes stock')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-sm font-semibold text-electric">Surveillance</p>
            <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Alertes de stock</h1>
            <p class="mt-1 text-sm text-muted">Réapprovisionnez les produits avant la rupture.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-stat-card label="Stock faible" :value="$lowStock->count()" icon="fa-triangle-exclamation" tone="amber" />
            <x-stat-card label="Rupture de stock" :value="$outOfStock->count()" icon="fa-circle-exclamation" tone="red" />
        </div>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-6 py-4 dark:border-white/10">
                <h2 class="text-lg font-extrabold text-navy dark:text-white">Produits en alerte</h2>
            </div>

            @if ($lowStock->isEmpty() && $outOfStock->isEmpty())
                <x-empty-state title="Aucune alerte" message="Tous les niveaux de stock sont normaux." icon="fa-circle-check" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Produit</th><th>Catégorie</th><th>Stock</th><th>Seuil</th><th>État</th><th>Action</th></tr></thead>
                        <tbody>
                            @foreach ($lowStock->concat($outOfStock) as $product)
                                <tr data-row class="swipe-row">
                                    <td class="row-content font-bold">{{ $product->name }}</td>
                                    <td class="row-content">{{ $product->category?->name ?? '—' }}</td>
                                    <td class="row-content font-bold text-electric">{{ $product->stock_quantity }}</td>
                                    <td class="row-content text-muted">{{ $product->alert_threshold }}</td>
                                    <td class="row-content">
                                        <span class="badge {{ $product->stock_quantity == 0 ? 'bg-rose-500/10 text-rose-600' : 'bg-amber-500/10 text-amber-600' }}">
                                            {{ $product->stock_quantity == 0 ? 'Rupture' : 'Faible' }}
                                        </span>
                                    </td>
                                    <td class="row-content relative">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('stock.movements.create', ['product_id' => $product->id]) }}" class="btn-primary py-1.5 text-xs">
                                                <i class="fa-solid fa-plus"></i> Réapprovisionner
                                            </a>
                                            <button type="button" data-modal-open="#threshold-{{ $product->id }}" class="text-electric" title="Modifier le seuil">
                                                <i class="fa-solid fa-bell"></i>
                                            </button>
                                        </div>
                                    <div class="swipe-actions">
                                        <a href="{{ route('stock.movements.create', ['product_id' => $product->id]) }}" class="rounded-lg bg-electric px-3 py-1 text-xs text-white"><i class="fa-solid fa-plus"></i></a>
                                    </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    @foreach ($lowStock->concat($outOfStock) as $product)
        <x-modal id="threshold-{{ $product->id }}" title="Seuil d'alerte — {{ $product->name }}">
            <form method="POST" action="{{ route('stock.alerts.threshold', $product) }}" class="flex items-end gap-3" novalidate>
                @csrf @method('PUT')
                <div class="flex-1">
                    <label class="mb-2 block text-sm font-semibold">Nouveau seuil</label>
                    <input name="alert_threshold" type="number" min="0" value="{{ $product->alert_threshold }}" class="input-field" required>
                </div>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
            </form>
        </x-modal>
    @endforeach
@endsection
