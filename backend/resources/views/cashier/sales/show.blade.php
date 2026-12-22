@extends('layouts.app')

@section('title', 'Vente '.$sale->invoice_number)

@section('content')
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cashier.sales.index') }}" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Retour</a>
            <a href="{{ route('cashier.sales.receipt', $sale) }}" class="btn-secondary"><i class="fa-solid fa-print"></i> Ticket</a>
            <a href="{{ route('cashier.sales.invoice', $sale) }}" class="btn-primary"><i class="fa-solid fa-file-invoice"></i> Facture</a>
        </div>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap justify-between gap-4 border-b border-line px-6 py-5 dark:border-white/10">
                <div>
                    <p class="text-xs uppercase tracking-wider text-muted">Facture</p>
                    <p class="text-xl font-black text-electric">{{ $sale->invoice_number }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</p>
                    <p class="font-bold">{{ $sale->client?->name ?? 'Client anonyme' }}</p>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Produit</th><th>Qté</th><th>P.U.</th><th>Sous-total</th></tr></thead>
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

            <div class="border-t border-line p-6 text-right dark:border-white/10">
                <p class="text-sm text-muted">Remise : {{ money($sale->discount) }}</p>
                <p class="mt-1 text-2xl font-black text-electric">{{ money($sale->total) }}</p>
                @foreach ($sale->payments as $payment)
                    <p class="mt-1 text-xs text-muted">{{ strtoupper($payment->method) }} · {{ $payment->status }}</p>
                @endforeach
            </div>
        </section>
    </div>
@endsection
