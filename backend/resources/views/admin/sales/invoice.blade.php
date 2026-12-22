@extends('layouts.app')

{{-- Facture imprimable : les coordonnées de l'entreprise proviennent de la table settings via Setting::get(). --}}
@section('title', 'Facture '.$sale->invoice_number)

@section('content')
    <div class="mx-auto max-w-3xl space-y-4">
        {{-- Boutons d'interface exclus du papier (voir la règle CSS @media print en fin de page). --}}
        <div class="flex justify-end gap-2 no-print">
            <a href="{{ route('admin.sales.show', $sale) }}" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Retour</a>
            <button type="button" onclick="window.print()" class="btn-primary"><i class="fa-solid fa-print"></i> Imprimer</button>
        </div>

        <article class="card p-8">
            {{-- En-tête : logo, adresse et téléphone configurables, puis numéro et date de facture. --}}
            <header class="flex flex-wrap items-start justify-between gap-6 border-b border-line pb-6 dark:border-white/10">
                <div>
                    <img src="{{ asset('brand/sellio-logo-cropped.png') }}" alt="SELLIO" class="h-14 w-auto">
                    <p class="mt-3 text-sm text-muted">{{ \App\Models\Setting::get('company_address', 'Point de vente SELLIO') }}</p>
                    <p class="text-sm text-muted">{{ \App\Models\Setting::get('company_phone', '') }}</p>
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-black text-navy dark:text-white">FACTURE</h1>
                    <p class="mt-1 font-bold text-electric">{{ $sale->invoice_number }}</p>
                    <p class="text-sm text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</p>
                </div>
            </header>

            {{-- Blocs client / caissier : valeurs de repli si la vente est anonyme. --}}
            <section class="grid gap-6 py-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Client</p>
                    <p class="mt-1 font-bold">{{ $sale->client?->name ?? 'Client anonyme' }}</p>
                    <p class="text-sm text-muted">{{ $sale->client?->email }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Caissier</p>
                    <p class="mt-1 font-bold">{{ $sale->cashier?->name }}</p>
                    <p class="text-sm text-muted">{{ $sale->payments->first()?->method }}</p>
                </div>
            </section>

            {{-- Lignes facturées : prix unitaire × quantité donne le total de la ligne. --}}
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Produit</th><th>Qté</th><th>P.U.</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <td class="font-bold">{{ $item->product?->name }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ money($item->unit_price) }}</td>
                                <td class="font-bold">{{ money($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- La remise est déduite du sous-total pour obtenir le total à payer. --}}
            <footer class="mt-6 flex justify-end border-t border-line pt-6 dark:border-white/10">
                <div class="w-full max-w-xs space-y-1">
                    <div class="flex justify-between text-sm"><span class="text-muted">Sous-total</span><span>{{ money($sale->subtotal) }}</span></div>
                    <div class="flex justify-between text-sm"><span class="text-muted">Remise</span><span>- {{ money($sale->discount) }}</span></div>
                    <div class="flex justify-between border-t border-line pt-2 text-lg font-black text-electric dark:border-white/10">
                        <span>Total</span><span>{{ money($sale->total) }}</span>
                    </div>
                </div>
            </footer>
        </article>
    </div>
@endsection

{{-- Feuille de style dédiée à l'impression : on retire les boutons et on force un fond blanc. --}}
@push('styles')
<style>
    @media print { .no-print { display: none !important; } body { background: #fff !important; } }
</style>
@endpush
