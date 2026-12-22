@extends('layouts.app')

@section('title', 'Mes achats')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-sm font-semibold text-electric">Historique personnel</p>
            <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Mes achats</h1>
            <p class="mt-1 text-sm text-muted">Retrouvez toutes vos factures et vos achats.</p>
        </div>

        <section class="card overflow-hidden">
            @if ($purchases->isEmpty())
                <x-empty-state title="Aucun achat" message="Vos achats apparaîtront ici après votre première commande." icon="fa-bag-shopping" :route="route('client.catalog.index')" label="Voir le catalogue" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Facture</th><th>Articles</th><th>Paiement</th><th>Total</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($purchases as $sale)
                                <tr data-row class="swipe-row">
                                    <td class="row-content font-bold text-electric">{{ $sale->invoice_number }}</td>
                                    <td class="row-content">{{ $sale->items->sum('quantity') }}</td>
                                    <td class="row-content"><span class="badge bg-slate-500/10 text-muted">{{ $sale->payments->first()?->method ?? '—' }}</span></td>
                                    <td class="row-content font-bold">{{ money($sale->total) }}</td>
                                    <td class="row-content text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</td>
                                    <td class="row-content relative">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('client.purchases.show', $sale) }}" class="text-electric" title="Détails"><i class="fa-solid fa-eye"></i></a>
                                            <a href="{{ route('client.purchases.invoice', $sale) }}" class="text-emerald-600" title="Facture"><i class="fa-solid fa-file-invoice"></i></a>
                                        </div>
                                    <div class="swipe-actions">
                                        <a href="{{ route('client.purchases.show', $sale) }}" class="rounded-lg bg-electric px-3 py-1 text-xs text-white"><i class="fa-solid fa-eye"></i></a>
                                    </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line p-4 dark:border-white/10">{{ $purchases->links() }}</div>
            @endif
        </section>
    </div>
@endsection
