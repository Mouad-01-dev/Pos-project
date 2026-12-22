@extends('layouts.app')

@section('title', 'Produits demandés')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Analyse sur 30 jours</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Produits les plus demandés</h1>
                <p class="mt-1 text-sm text-muted">Classement basé sur les quantités réellement vendues.</p>
            </div>
            <a href="{{ route('stock.dashboard') }}" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Tableau de bord</a>
        </div>

        <section class="card overflow-hidden">
            @if ($products->isEmpty())
                <x-empty-state title="Aucune donnée" message="Les ventes des 30 derniers jours alimenteront ce classement." icon="fa-fire" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>#</th><th>Produit</th><th>SKU</th><th>Quantité vendue</th><th>Chiffre d'affaires</th><th>Part</th></tr></thead>
                        <tbody>
                            @php $peak = $products->max('total_quantity') ?: 1; @endphp
                            @foreach ($products as $product)
                                <tr data-row>
                                    <td class="font-bold text-muted">{{ $loop->iteration }}</td>
                                    <td class="font-bold">
                                        <span class="flex items-center gap-2">
                                            @if ($loop->iteration <= 3)
                                                <i class="fa-solid fa-medal text-amber-500"></i>
                                            @endif
                                            {{ $product->name }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-muted">{{ $product->sku }}</td>
                                    <td class="font-bold text-electric">{{ $product->total_quantity }}</td>
                                    <td class="font-bold">{{ money($product->total_amount) }}</td>
                                    <td class="w-40">
                                        <x-progress :value="($product->total_quantity / $peak) * 100" color="bg-electric" />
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
