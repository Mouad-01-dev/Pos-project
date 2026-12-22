@extends('layouts.app')

{{-- Formulaire produit unique pour la création et l'édition : $product->exists choisit la route, la méthode et le libellé. --}}
@section('title', $product->exists ? 'Modifier produit' : 'Nouveau produit')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-muted hover:text-electric">
            <i class="fa-solid fa-arrow-left mr-2"></i> Retour aux produits
        </a>

        <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="card space-y-6 p-6" novalidate>
            {{-- Jeton CSRF puis simulation de PUT pour la mise à jour ; old() conserve les valeurs après une erreur de validation. --}}
            @csrf
            @if ($product->exists) @method('PUT') @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-2 block text-sm font-semibold">Nom du produit</label>
                    <input id="name" name="name" value="{{ old('name', $product->name) }}" required data-validate class="input-field @error('name') is-invalid @enderror">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category_id" class="mb-2 block text-sm font-semibold">Catégorie</label>
                    <select id="category_id" name="category_id" required data-validate class="input-field @error('category_id') is-invalid @enderror">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sku" class="mb-2 block text-sm font-semibold">SKU</label>
                    <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required data-validate class="input-field @error('sku') is-invalid @enderror">
                    @error('sku') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="barcode" class="mb-2 block text-sm font-semibold">Code-barres <span class="text-muted">(facultatif)</span></label>
                    <input id="barcode" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="input-field @error('barcode') is-invalid @enderror">
                    @error('barcode') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                {{-- Les montants acceptent deux décimales (step="0.01") et ne peuvent pas être négatifs. --}}
                <div>
                    <label for="price" class="mb-2 block text-sm font-semibold">Prix de vente</label>
                    <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $product->price) }}" required data-validate class="input-field @error('price') is-invalid @enderror">
                    @error('price') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cost" class="mb-2 block text-sm font-semibold">Coût d'achat</label>
                    <input id="cost" name="cost" type="number" step="0.01" min="0" value="{{ old('cost', $product->cost) }}" class="input-field">
                </div>

                {{-- Seuil utilisé par la vue Stock pour colorer les niveaux et signaler les ruptures. --}}
                <div>
                    <label for="stock_quantity" class="mb-2 block text-sm font-semibold">Quantité en stock</label>
                    <input id="stock_quantity" name="stock_quantity" type="number" min="0" value="{{ old('stock_quantity', $product->stock_quantity) }}" required data-validate class="input-field @error('stock_quantity') is-invalid @enderror">
                    @error('stock_quantity') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="alert_threshold" class="mb-2 block text-sm font-semibold">Seuil d'alerte</label>
                    <input id="alert_threshold" name="alert_threshold" type="number" min="0" value="{{ old('alert_threshold', $product->alert_threshold) }}" required data-validate class="input-field @error('alert_threshold') is-invalid @enderror">
                    @error('alert_threshold') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-semibold">Description</label>
                    <textarea id="description" name="description" rows="3" class="input-field">{{ old('description', $product->description) }}</textarea>
                </div>

                {{-- Un produit inactif reste en base mais disparaît du catalogue et de la caisse. --}}
                <label class="flex items-center gap-3 sm:col-span-2">
                    <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-electric" @checked(old('is_active', $product->exists ? $product->is_active : true))>
                    <span class="text-sm font-semibold">Produit actif</span>
                </label>
            </div>

            <div class="flex justify-end gap-3 border-t border-line pt-5 dark:border-white/10">
                <a href="{{ route('admin.products.index') }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
            </div>
        </form>
    </div>
@endsection
