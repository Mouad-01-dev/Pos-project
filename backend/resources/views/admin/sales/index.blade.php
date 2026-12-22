@extends('layouts.app')

{{-- Toutes les ventes : le contrôleur fournit $sales (paginator) et les indicateurs $revenue, $count, $average. --}}
@section('title', 'Toutes les ventes')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Chiffre d'affaires" :value="money($revenue)" icon="fa-coins" tone="green" />
            <x-stat-card label="Nombre de ventes" :value="$count" icon="fa-cash-register" tone="blue" />
            <x-stat-card label="Panier moyen" :value="money($average)" icon="fa-chart-simple" tone="navy" />
        </div>

        {{-- Filtre par période : from et to sont lus par le contrôleur pour limiter les ventes affichées. --}}
        <form method="GET" action="{{ route('admin.sales.index') }}" class="card flex flex-wrap gap-3 p-4">
            <input type="date" name="from" value="{{ request('from') }}" class="input-field max-w-xs">
            <input type="date" name="to" value="{{ request('to') }}" class="input-field max-w-xs">
            <button class="btn-secondary"><i class="fa-solid fa-filter"></i> Filtrer</button>
        </form>

        <section class="card overflow-hidden">
            {{-- Skeleton affiché pendant le chargement ; l'événement sellio:loaded déclenché en bas de page révèle le tableau. --}}
            <x-skeleton lines="5" data-skeleton-for="#sales-table" class="p-6" />
            <div id="sales-table" class="hidden">
                @if ($sales->isEmpty())
                    <x-empty-state title="Aucune vente" message="Aucune vente ne correspond aux filtres." icon="fa-receipt" />
                @else
                    <div class="border-b border-line p-4 dark:border-white/10">
                        <input type="search" data-table-search class="input-field max-w-sm" placeholder="Rechercher une facture…">
                    </div>
                    {{-- Chaque ligne résume une vente ; la première ligne de paiement sert de méthode affichée. --}}
                    <div class="table-wrap">
                        <table class="data-table" data-table>
                            <thead><tr><th>Facture</th><th>Client</th><th>Caissier</th><th>Paiement</th><th>Total</th><th>Date</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($sales as $sale)
                                    <tr data-row>
                                        <td class="font-bold text-electric">{{ $sale->invoice_number }}</td>
                                        <td>{{ $sale->client?->name ?? 'Anonyme' }}</td>
                                        <td>{{ $sale->cashier?->name }}</td>
                                        <td><span class="badge bg-emerald-500/10 text-emerald-600">{{ $sale->payments->first()?->method ?? '—' }}</span></td>
                                        <td class="font-bold">{{ money($sale->total) }}</td>
                                        <td class="text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.sales.show', $sale) }}" class="text-electric"><i class="fa-solid fa-eye"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-line p-4 dark:border-white/10">{{ $sales->links() }}</div>
                @endif
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    // Avertit le script global que le tableau est prêt : il masque le skeleton et affiche la liste.
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('sales-table')?.dispatchEvent(new Event('sellio:loaded'));
    });
</script>
@endpush
