@extends('layouts.app')

{{-- Détail d'une vente : $sale arrive avec ses relations items, payments, client et cashier déjà chargées. --}}
@section('title', 'Vente '.$sale->invoice_number)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('admin.sales.index') }}" class="text-sm font-semibold text-muted hover:text-electric">
                <i class="fa-solid fa-arrow-left mr-2"></i> Retour aux ventes
            </a>
            <a href="{{ route('admin.sales.invoice', $sale) }}" class="btn-primary">
                <i class="fa-solid fa-file-invoice"></i> Voir la facture
            </a>
        </div>

        {{-- Résumé : la quantité d'articles est la somme des lignes de vente. --}}
        <div class="grid gap-4 sm:grid-cols-4">
            <x-stat-card label="Total" :value="money($sale->total)" icon="fa-coins" tone="green" />
            <x-stat-card label="Articles" :value="$sale->items->sum('quantity')" icon="fa-box" tone="blue" />
            <x-stat-card label="Client" :value="$sale->client?->name ?? 'Anonyme'" icon="fa-user" tone="navy" />
            <x-stat-card label="Caissier" :value="$sale->cashier?->name ?? '—'" icon="fa-user-tie" tone="amber" />
        </div>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-6 py-4 dark:border-white/10">
                <h2 class="text-lg font-extrabold">Détails de la vente</h2>
                <p class="text-xs text-muted">{{ $sale->invoice_number }} · {{ $sale->sold_at?->format('d/m/Y H:i') }}</p>
            </div>
            {{-- Lignes de vente : le sous-total de chaque ligne est calculé par le modèle SaleDetail. --}}
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Remise</th><th>Sous-total</th></tr></thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <td class="font-bold">{{ $item->product?->name }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ money($item->unit_price) }}</td>
                                <td>{{ money($item->discount) }}</td>
                                <td class="font-bold">{{ money($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Totaux et règlements : une même vente peut être réglée par plusieurs paiements. --}}
            <div class="border-t border-line p-6 text-right dark:border-white/10">
                <p class="text-sm text-muted">Sous-total : {{ money($sale->subtotal) }}</p>
                <p class="text-sm text-muted">Remise : {{ money($sale->discount) }}</p>
                <p class="mt-2 text-2xl font-black text-electric">{{ money($sale->total) }}</p>
                @foreach ($sale->payments as $payment)
                    <p class="mt-1 text-xs text-muted">Payé par {{ $payment->method }} · {{ $payment->paid_at?->format('d/m/Y H:i') }}</p>
                @endforeach
            </div>
        </section>
    </div>
@endsection
