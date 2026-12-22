@extends('layouts.app')

{{-- Historique des mouvements : $movements est paginé ; quantity est signé (+ entrée, - sortie) avec stock avant / après. --}}
@section('title', 'Mouvements de stock')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-black text-navy dark:text-white">Historique des mouvements</h1>
            <a href="{{ route('admin.stock.index') }}" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Stocks</a>
        </div>

        <section class="card overflow-hidden">
            @if ($movements->isEmpty())
                <x-empty-state title="Aucun mouvement" message="Les entrées et sorties apparaîtront ici." icon="fa-arrow-right-arrow-left" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Produit</th><th>Type</th><th>Quantité</th><th>Avant</th><th>Après</th><th>Utilisateur</th><th>Date</th></tr></thead>
                        <tbody>
                            @foreach ($movements as $movement)
                                <tr data-row>
                                    <td class="font-bold">{{ $movement->product?->name }}</td>
                                    <td>
                                        {{-- Couleur selon le type ; strtoupper() rend le badge plus lisible. --}}
                                        <span class="badge {{ $movement->type === 'in' ? 'bg-emerald-500/10 text-emerald-600' : ($movement->type === 'out' ? 'bg-rose-500/10 text-rose-600' : 'bg-electric/10 text-electric') }}">
                                            {{ strtoupper($movement->type) }}
                                        </span>
                                    </td>
                                    {{-- Signe + explicite pour les entrées ; les sorties portent déjà un signe -. --}}
                                    <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                                    <td class="text-muted">{{ $movement->previous_stock }}</td>
                                    <td class="font-bold">{{ $movement->new_stock }}</td>
                                    <td>{{ $movement->user?->name }}</td>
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
