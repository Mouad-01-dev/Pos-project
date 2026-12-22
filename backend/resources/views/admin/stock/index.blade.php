@extends('layouts.app')

{{-- Vue d'ensemble du stock : $value (valeur totale), $lowCount, $outCount et $filter (all / low / out). --}}
@section('title', 'Stocks')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Valeur du stock" :value="money($value)" icon="fa-coins" tone="green" />
            <x-stat-card label="Stock faible" :value="$lowCount" icon="fa-triangle-exclamation" tone="amber" :url="route('admin.stock.index', ['filter' => 'low'])" />
            <x-stat-card label="Ruptures" :value="$outCount" icon="fa-circle-exclamation" tone="red" :url="route('admin.stock.index', ['filter' => 'out'])" />
        </div>

        {{-- Filtres par query string (?filter=low / ?filter=out) relus par le contrôleur. --}}
        <div class="flex flex-wrap gap-2">
            @foreach (['all' => 'Tous', 'low' => 'Stock faible', 'out' => 'Ruptures'] as $key => $label)
                <a href="{{ route('admin.stock.index', ['filter' => $key]) }}"
                   class="rounded-xl px-4 py-2 text-sm font-bold transition {{ $filter === $key ? 'bg-electric text-white shadow-lg shadow-electric/25' : 'card text-muted hover:text-electric' }}">
                    {{ $label }}
                </a>
            @endforeach
            <a href="{{ route('admin.stock.movements') }}" class="btn-secondary ml-auto">
                <i class="fa-solid fa-arrow-right-arrow-left"></i> Voir les mouvements
            </a>
        </div>

        <section class="card overflow-hidden">
            @if ($products->isEmpty())
                <x-empty-state title="Aucun produit" message="Aucun produit ne correspond à ce filtre." icon="fa-warehouse" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Produit</th><th>Catégorie</th><th>Stock</th><th>Seuil</th><th>Prix</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr data-row>
                                    <td class="font-bold">{{ $product->name }}</td>
                                    <td>{{ $product->category?->name ?? '—' }}</td>
                                    <td>
                                        {{-- Couleurs : rouge = rupture, orange = sous le seuil, vert = niveau normal. --}}
                                        <span class="badge {{ $product->stock_quantity == 0 ? 'bg-rose-500/10 text-rose-600' : ($product->stock_quantity <= $product->alert_threshold ? 'bg-amber-500/10 text-amber-600' : 'bg-emerald-500/10 text-emerald-600') }}">
                                            {{ $product->stock_quantity }}
                                        </span>
                                        {{-- Barre relative à trois fois le seuil d'alerte, plafonnée à 100 %. --}}
                                        <div class="mt-1 w-24"><x-progress :value="min(100, ($product->stock_quantity / max(1, $product->alert_threshold * 3)) * 100)" :color="$product->stock_quantity <= $product->alert_threshold ? 'bg-amber-500' : 'bg-emerald-500'" /></div>
                                    </td>
                                    <td>{{ $product->alert_threshold }}</td>
                                    <td class="font-bold text-electric">{{ money($product->price) }}</td>
                                    <td>
                                        <button type="button" data-modal-open="#adjust-{{ $product->id }}" class="text-electric" title="Ajuster">
                                            <i class="fa-solid fa-sliders"></i>
                                        </button>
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

    {{-- Une modale par produit : premier formulaire = mouvement, second = changement du seuil. --}}
    @foreach ($products as $product)
        <x-modal id="adjust-{{ $product->id }}" title="Ajuster le stock — {{ $product->name }}">
            <div class="space-y-5">
                <div>
                    <p class="text-sm text-muted">Stock actuel</p>
                    <p class="text-2xl font-black text-electric">{{ $product->stock_quantity }}</p>
                </div>
                {{-- Les types in / out / adjustment sont traduits en quantité signée par le contrôleur. --}}
                <form method="POST" action="{{ route('admin.stock.adjust', $product) }}" class="space-y-4" novalidate>
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold">Type</label>
                            <select name="type" class="input-field" required>
                                <option value="in">Entrée</option>
                                <option value="out">Sortie</option>
                                <option value="adjustment">Ajustement (±)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold">Quantité</label>
                            <input name="quantity" type="number" required class="input-field" value="1">
                        </div>
                    </div>
                    <input name="reason" class="input-field" placeholder="Motif (facultatif)">
                    <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-check"></i> Valider le mouvement</button>
                </form>

                {{-- Formulaire séparé : modifier le seuil ne crée pas de mouvement de stock. --}}
                <form method="POST" action="{{ route('admin.stock.threshold', $product) }}" class="flex items-end gap-3 border-t border-line pt-4 dark:border-white/10" novalidate>
                    @csrf @method('PUT')
                    <div class="flex-1">
                        <label class="mb-2 block text-sm font-semibold">Seuil d'alerte</label>
                        <input name="alert_threshold" type="number" min="0" value="{{ $product->alert_threshold }}" class="input-field">
                    </div>
                    <button type="submit" class="btn-secondary"><i class="fa-solid fa-bell"></i> Seuil</button>
                </form>
            </div>
        </x-modal>
    @endforeach
@endsection
