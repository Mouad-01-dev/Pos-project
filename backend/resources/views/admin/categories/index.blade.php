@extends('layouts.app')

{{-- Catégories : création rapide à gauche, liste paginée à droite et modification via une modale par catégorie. --}}
@section('title', 'Catégories')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Colonne de création : formulaire POST indépendant de la liste. --}}
        <section class="card h-fit p-6">
            <h2 class="text-lg font-extrabold text-navy dark:text-white">Nouvelle catégorie</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-5 space-y-4" novalidate>
                @csrf
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold">Nom</label>
                    <input id="name" name="name" value="{{ old('name') }}" required data-validate class="input-field @error('name') is-invalid @enderror">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="mb-2 block text-sm font-semibold">Description</label>
                    <textarea id="description" name="description" rows="3" class="input-field">{{ old('description') }}</textarea>
                </div>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-electric" checked>
                    <span class="text-sm font-semibold">Active</span>
                </label>
                <button type="submit" class="btn-primary w-full whitespace-nowrap"><i class="fa-solid fa-plus"></i> Créer</button>
            </form>
        </section>

        {{-- products_count est chargé avec withCount() dans le contrôleur. --}}
        <section class="card overflow-hidden lg:col-span-2">
            @if ($categories->isEmpty())
                <x-empty-state title="Aucune catégorie" message="Créez votre première catégorie." icon="fa-layer-group" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead><tr><th>Nom</th><th>Produits</th><th>slug</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr data-row class="swipe-row">
                                    <td class="row-content font-bold">{{ $category->name }}</td>
                                    <td class="row-content"><span class="badge bg-electric/10 text-electric">{{ $category->products_count }}</span></td>
                                    <td class="row-content text-xs text-muted">{{ $category->slug }}</td>
                                    <td class="row-content relative">
                                        <div class="flex items-center gap-2">
                                            {{-- data-modal-open cible l'identifiant #cat-{id} de la modale déclarée plus bas. --}}
                                            <button type="button" data-modal-open="#cat-{{ $category->id }}" class="text-electric" title="Modifier"><i class="fa-solid fa-pen"></i></button>
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Supprimer cette catégorie ?')">
                                                @csrf @method('DELETE')
                                                <button class="text-rose-600" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                        {{-- Version mobile de l'action « Modifier », révélée au swipe. --}}
                                        <div class="swipe-actions">
                                            <button type="button" data-modal-open="#cat-{{ $category->id }}" class="rounded-lg bg-electric px-3 py-1 text-xs text-white"><i class="fa-solid fa-pen"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line p-4 dark:border-white/10">{{ $categories->links() }}</div>
            @endif
        </section>
    </div>

    {{-- Une modale par catégorie : le formulaire en PUT écrase les valeurs affichées. --}}
    @foreach ($categories as $category)
        <x-modal id="cat-{{ $category->id }}" title="Modifier {{ $category->name }}">
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="space-y-4" novalidate>
                @csrf @method('PUT')
                <div>
                    <label class="mb-2 block text-sm font-semibold">Nom</label>
                    <input name="name" value="{{ $category->name }}" required data-validate class="input-field">
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold">Description</label>
                    <textarea name="description" rows="3" class="input-field">{{ $category->description }}</textarea>
                </div>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-electric" @checked($category->is_active)>
                    <span class="text-sm font-semibold">Active</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" data-modal-close class="btn-secondary">Annuler</button>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
                </div>
            </form>
        </x-modal>
    @endforeach
@endsection
