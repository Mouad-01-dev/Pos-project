@extends('layouts.app')

@section('title', 'Ticket '.$sale->invoice_number)

@section('content')
    <div class="mx-auto max-w-sm space-y-4">
        <div class="flex gap-2 no-print">
            <a href="{{ route('cashier.sales.index') }}" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Retour</a>
            <button type="button" onclick="window.print()" class="btn-primary"><i class="fa-solid fa-print"></i> Imprimer</button>
        </div>

        <article class="rounded-2xl bg-white p-6 text-navy shadow-xl">
            <div class="text-center">
                <img src="{{ asset('brand/sellio-logo-cropped.png') }}" alt="SELLIO" class="mx-auto h-14 w-auto">
                <p class="mt-2 text-xs text-muted">Point de vente SELLIO</p>
                <h1 class="mt-4 font-mono text-lg font-black">{{ $sale->invoice_number }}</h1>
                <p class="text-xs text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }} · {{ $sale->cashier?->name }}</p>
            </div>

            <div class="my-5 border-t border-dashed border-slate-300"></div>

            <div class="space-y-2 font-mono text-sm">
                @foreach ($sale->items as $item)
                    <div class="flex justify-between gap-2">
                        <span class="truncate">{{ $item->quantity }} × {{ $item->product?->name }}</span>
                        <span>{{ money($item->subtotal) }}</span>
                    </div>
                @endforeach
            </div>

            <div class="my-5 border-t border-dashed border-slate-300"></div>

            <div class="space-y-1 font-mono text-sm">
                <div class="flex justify-between"><span>SOUS-TOTAL</span><span>{{ money($sale->subtotal) }}</span></div>
                <div class="flex justify-between"><span>REMISE</span><span>-{{ money($sale->discount) }}</span></div>
                <div class="flex justify-between border-t border-slate-300 pt-2 text-lg font-black">
                    <span>TOTAL</span><span>{{ money($sale->total) }}</span>
                </div>
                <div class="flex justify-between pt-1 text-xs text-muted">
                    <span>{{ strtoupper($sale->payments->first()?->method ?? 'cash') }}</span>
                    <span>{{ $sale->client?->name ?? 'Anonyme' }}</span>
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-muted">Merci pour votre achat — SELLIO</p>
        </article>
    </div>
@endsection

@push('styles')
<style>@media print { .no-print { display: none !important; } body { background: #fff !important; } }</style>
@endpush
