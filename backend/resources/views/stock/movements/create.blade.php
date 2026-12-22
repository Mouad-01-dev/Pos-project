@extends('layouts.app')

@section('title', 'Nouveau mouvement')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <a href="{{ route('stock.movements.index') }}" class="text-sm font-semibold text-muted hover:text-electric">
            <i class="fa-solid fa-arrow-left mr-2"></i> Retour aux mouvements
        </a>

        <form method="POST" action="{{ route('stock.movements.store') }}" class="card space-y-5 p-6" novalidate>
            @csrf

            <div>
                <p class="text-sm font-semibold text-electric">Mouvement de stock</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Enregistrer un mouvement</h1>
                <p class="mt-1 text-sm text-muted">Le stock du produit sera mis à jour automatiquement et en toute sécurité.</p>
            </div>

            <div>
                <label for="product_id" class="mb-2 block text-sm font-semibold">Produit</label>
                <select id="product_id" name="product_id" required data-validate class="input-field @error('product_id') is-invalid @enderror">
                    <option value="">— Choisir un produit —</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id', request('product_id')) == $product->id)>
                            {{ $product->name }} ({{ $product->stock_quantity }} en stock)
                        </option>
                    @endforeach
                </select>
                @error('product_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="type" class="mb-2 block text-sm font-semibold">Type de mouvement</label>
                <select id="type" name="type" required data-validate class="input-field @error('type') is-invalid @enderror">
                    <option value="in">Entrée de stock</option>
                    <option value="out">Sortie de stock</option>
                    <option value="adjustment">Ajustement (+ / -)</option>
                </select>
                @error('type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="quantity" class="mb-2 block text-sm font-semibold">Quantité</label>
                    <input id="quantity" name="quantity" type="number" value="{{ old('quantity', 1) }}" required data-validate class="input-field @error('quantity') is-invalid @enderror">
                    @error('quantity') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reference" class="mb-2 block text-sm font-semibold">Référence <span class="text-muted">(facultatif)</span></label>
                    <input id="reference" name="reference" value="{{ old('reference') }}" class="input-field" placeholder="BL-2026-001">
                </div>
            </div>

            <div>
                <label for="reason" class="mb-2 block text-sm font-semibold">Motif <span class="text-muted">(facultatif)</span></label>
                <textarea id="reason" name="reason" rows="3" class="input-field" placeholder="Réapprovisionnement, inventaire, casse…">{{ old('reason') }}</textarea>
            </div>

            <div class="flex justify-end gap-3 border-t border-line pt-5 dark:border-white/10">
                <a href="{{ route('stock.movements.index') }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-check"></i> Valider</button>
            </div>
        </form>
    </div>
@endsection
