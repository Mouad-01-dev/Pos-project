@extends('layouts.app')

@section('title', 'Facture '.$sale->invoice_number)

@section('content')
    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex justify-end gap-2 no-print">
            <a href="{{ route('client.purchases.show', $sale) }}" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Retour</a>
            <button type="button" onclick="window.print()" class="btn-primary"><i class="fa-solid fa-print"></i> Imprimer</button>
        </div>

        <article class="card p-8">
            <header class="flex flex-wrap justify-between gap-6 border-b border-line pb-6 dark:border-white/10">
                <div>
                    <img src="{{ asset('brand/sellio-logo-cropped.png') }}" alt="SELLIO" class="h-14 w-auto">
                    <p class="mt-3 text-sm text-muted">{{ \App\Models\Setting::get('company_address', 'Point de vente SELLIO') }}</p>
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-black">FACTURE</h1>
                    <p class="font-bold text-electric">{{ $sale->invoice_number }}</p>
                    <p class="text-sm text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</p>
                </div>
            </header>

            <section class="grid gap-4 py-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase text-muted">Client</p>
                    <p class="font-bold">{{ $sale->client?->name ?? 'Client anonyme' }}</p>
                    <p class="text-sm text-muted">{{ $sale->client?->email }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-bold uppercase text-muted">Caissier</p>
                    <p class="font-bold">{{ $sale->cashier?->name }}</p>
                </div>
            </section>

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

            <footer class="mt-6 flex justify-end border-t border-line pt-6 dark:border-white/10">
                <div class="w-full max-w-xs space-y-1">
                    <div class="flex justify-between text-sm"><span>Sous-total</span><span>{{ money($sale->subtotal) }}</span></div>
                    <div class="flex justify-between text-sm"><span>Remise</span><span>-{{ money($sale->discount) }}</span></div>
                    <div class="flex justify-between border-t border-line pt-2 text-lg font-black text-electric dark:border-white/10">
                        <span>Total</span><span>{{ money($sale->total) }}</span>
                    </div>
                </div>
            </footer>
        </article>
    </div>
@endsection

@push('styles')
<style>@media print { .no-print { display: none !important; } body { background: #fff !important; } }</style>
@endpush
