@extends('layouts.app')

@section('title', 'Mon profil')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <p class="text-sm font-semibold text-electric">Mon compte</p>
            <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Mon profil</h1>
            <p class="mt-1 text-sm text-muted">Modifiez vos informations personnelles et votre mot de passe.</p>
        </div>

        <form method="POST" action="{{ route('client.profile.update') }}" class="card space-y-5 p-6" novalidate>
            @csrf @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold">Nom complet</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required data-validate class="input-field @error('name') is-invalid @enderror">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold">Adresse e-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required data-validate class="input-field @error('email') is-invalid @enderror">
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="mb-2 block text-sm font-semibold">Téléphone</label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="input-field">
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="mb-2 block text-sm font-semibold">Adresse</label>
                    <textarea id="address" name="address" rows="3" class="input-field">{{ old('address', $client->address) }}</textarea>
                </div>
            </div>

            <div class="flex justify-end border-t border-line pt-5 dark:border-white/10">
                <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications</button>
            </div>
        </form>

        <form method="POST" action="{{ route('client.profile.password') }}" class="card space-y-5 p-6" novalidate>
            @csrf @method('PUT')

            <div>
                <h2 class="text-lg font-extrabold text-navy dark:text-white">Changer le mot de passe</h2>
                <p class="mt-1 text-sm text-muted">Utilisez au moins 8 caractères.</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="current_password" class="mb-2 block text-sm font-semibold">Mot de passe actuel</label>
                    <input id="current_password" name="current_password" type="password" required data-validate class="input-field @error('current_password') is-invalid @enderror">
                    @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold">Nouveau mot de passe</label>
                    <input id="password" name="password" type="password" minlength="8" required data-validate class="input-field @error('password') is-invalid @enderror">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold">Confirmer le mot de passe</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required data-validate class="input-field">
                </div>
            </div>

            <div class="flex justify-end border-t border-line pt-5 dark:border-white/10">
                <button type="submit" class="btn-primary"><i class="fa-solid fa-key"></i> Modifier le mot de passe</button>
            </div>
        </form>
    </div>
@endsection
