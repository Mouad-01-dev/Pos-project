@extends('layouts.app')

@section('title', 'Mon espace')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Espace client</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Bonjour, {{ $user->name }}</h1>
            </div>
            <a href="{{ route('client.catalog.index') }}" class="btn-primary">
                <i class="fa-solid fa-store"></i> Découvrir le catalogue
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Mes achats" :value="$purchasesCount" icon="fa-bag-shopping" tone="blue" :url="route('client.purchases.index')" />
            <x-stat-card label="Total dépensé" :value="money($totalSpent)" icon="fa-coins" tone="green" />
            <x-stat-card label="Mon profil" :value="$client->name" icon="fa-user" tone="navy" :url="route('client.profile.edit')" />
        </div>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-line px-6 py-4 dark:border-white/10">
                <h2 class="text-lg font-extrabold text-navy dark:text-white">Mes derniers achats</h2>
                <a href="{{ route('client.purchases.index') }}" class="text-sm font-bold text-electric">Tout voir</a>
            </div>

            @if ($recentPurchases->isEmpty())
                <x-empty-state title="Aucun achat" message="Vos achats apparaîtront ici après votre première commande." icon="fa-bag-shopping" :route="route('client.catalog.index')" label="Voir le catalogue" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Facture</th><th>Articles</th><th>Total</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($recentPurchases as $sale)
                                <tr data-row>
                                    <td class="font-bold text-electric">{{ $sale->invoice_number }}</td>
                                    <td>{{ $sale->items->sum('quantity') }}</td>
                                    <td class="font-bold">{{ money($sale->total) }}</td>
                                    <td class="text-muted">{{ $sale->sold_at?->format('d/m/Y') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('client.purchases.show', $sale) }}" class="text-electric"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
