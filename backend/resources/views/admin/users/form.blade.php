@extends('layouts.app')

{{-- Formulaire partagé création / modification : $user->exists détermine l'action, la méthode HTTP et le libellé du bouton. --}}
@section('title', $user->exists ? 'Modifier utilisateur' : 'Nouvel utilisateur')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-muted hover:text-electric">
            <i class="fa-solid fa-arrow-left mr-2"></i> Retour aux utilisateurs
        </a>

        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card space-y-5 p-6" novalidate>
            {{-- @csrf protège contre la forge de requête ; @method('PUT') simule une mise à jour (le navigateur ne connaît que GET/POST). --}}
            @csrf
            @if ($user->exists) @method('PUT') @endif

            {{-- old() réaffiche la valeur soumise après une erreur de validation, sinon la valeur actuelle du modèle est utilisée. --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold">Nom complet</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required data-validate class="input-field @error('name') is-invalid @enderror">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required data-validate class="input-field @error('email') is-invalid @enderror">
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="mb-2 block text-sm font-semibold">Téléphone</label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="input-field">
                </div>
                <div>
                    <label for="role_id" class="mb-2 block text-sm font-semibold">Rôle</label>
                    <select id="role_id" name="role_id" required data-validate class="input-field @error('role_id') is-invalid @enderror">
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    @error('role_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    {{-- En modification, laisser le mot de passe vide signifie « ne pas le changer ». --}}
                    <label for="password" class="mb-2 block text-sm font-semibold">
                        Mot de passe {{ $user->exists ? '(laisser vide pour inchangé)' : '' }}
                    </label>
                    <input id="password" name="password" type="password" minlength="8" @unless($user->exists) required @endunless data-validate class="input-field @error('password') is-invalid @enderror">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end">
                    {{-- Un nouveau compte est actif par défaut ; une nouvelle valeur false doit être envoyée explicitement. --}}
                    <label class="flex items-center gap-3 rounded-xl border border-line px-4 py-3 text-sm font-semibold dark:border-white/10">
                        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-electric" @checked(old('is_active', $user->exists ? $user->is_active : true))>
                        Compte actif
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-line pt-5 dark:border-white/10">
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> {{ $user->exists ? 'Mettre à jour' : 'Créer' }}
                </button>
            </div>
        </form>
    </div>
@endsection
