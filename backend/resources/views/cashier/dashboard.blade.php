@extends('layouts.app')

@section('title', 'Espace caissier')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Aujourd'hui</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Bonjour, {{ auth()->user()->name }}</h1>
            </div>
            <a href="{{ route('cashier.pos') }}" class="btn-primary"><i class="fa-solid fa-cash-register"></i> Ouvrir la caisse</a>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Ventes du jour" :value="$salesToday" icon="fa-cash-register" tone="blue" />
            <x-stat-card label="Montant encaissé" :value="money($amountToday)" icon="fa-coins" tone="green" />
            <x-stat-card label="Transactions" :value="$transactionsToday" icon="fa-receipt" tone="navy" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="card p-6 xl:col-span-2">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold">Dernières ventes</h2>
                    <a href="{{ route('cashier.sales.index') }}" class="text-sm font-bold text-electric">Tout voir</a>
                </div>

                @if ($recentSales->isEmpty())
                    <x-empty-state title="Aucune vente aujourd'hui" message="Ouvrez la caisse pour enregistrer votre première vente." icon="fa-receipt" :route="route('cashier.pos')" label="Ouvrir la caisse" />
                @else
                    <div class="table-wrap">
                        <table class="data-table" data-table>
                            <thead><tr><th>Facture</th><th>Client</th><th>Articles</th><th>Total</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($recentSales as $sale)
                                    <tr data-row>
                                        <td class="font-bold text-electric">{{ $sale->invoice_number }}</td>
                                        <td>{{ $sale->client?->name ?? 'Anonyme' }}</td>
                                        <td>{{ $sale->items->sum('quantity') }}</td>
                                        <td class="font-bold">{{ money($sale->total) }}</td>
                                        <td class="text-right"><a href="{{ route('cashier.sales.show', $sale) }}" class="text-electric"><i class="fa-solid fa-eye"></i></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="mb-5 text-lg font-extrabold">Produits les plus vendus</h2>
                @if ($topProducts->isEmpty())
                    <x-empty-state title="Aucun achat" message="Les produits les plus vendus s'afficheront ici." icon="fa-fire" />
                @else
                    <ul class="space-y-4">
                        @foreach ($topProducts as $product)
                            <li>
                                <div class="flex justify-between text-sm font-semibold">
                                    <span class="truncate">{{ $product->name }}</span>
                                    <span class="text-electric">{{ $product->total_quantity }}</span>
                                </div>
                                <div class="mt-2"><x-progress :value="min(100, ($product->total_quantity / max(1, $topProducts->max('total_quantity'))) * 100)" /></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
