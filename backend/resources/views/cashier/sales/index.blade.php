@extends('layouts.app')

@section('title', 'Mes ventes')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Historique personnel</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Mes ventes</h1>
            </div>
            <a href="{{ route('cashier.pos') }}" class="btn-primary"><i class="fa-solid fa-cash-register"></i> Nouvelle vente</a>
        </div>

        <form method="GET" action="{{ route('cashier.sales.index') }}" class="card flex flex-wrap gap-3 p-4">
            <input type="search" name="q" value="{{ request('q') }}" class="input-field max-w-xs" placeholder="Numéro de facture…">
            <button class="btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
        </form>

        <section class="card overflow-hidden">
            @if ($sales->isEmpty())
                <x-empty-state title="Aucune vente" message="Vos ventes enregistrées apparaîtront ici." icon="fa-receipt" :route="route('cashier.pos')" label="Ouvrir la caisse" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Facture</th><th>Client</th><th>Articles</th><th>Moyen</th><th>Total</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($sales as $sale)
                                <tr data-row>
                                    <td class="font-bold text-electric">{{ $sale->invoice_number }}</td>
                                    <td>{{ $sale->client?->name ?? 'Anonyme' }}</td>
                                    <td>{{ $sale->items->sum('quantity') }}</td>
                                    <td><span class="badge bg-slate-500/10 text-muted">{{ $sale->payments->first()?->method ?? '—' }}</span></td>
                                    <td class="font-bold">{{ money($sale->total) }}</td>
                                    <td class="text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('cashier.sales.show', $sale) }}" class="text-electric"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line p-4 dark:border-white/10">{{ $sales->links() }}</div>
            @endif
        </section>
    </div>
@endsection
