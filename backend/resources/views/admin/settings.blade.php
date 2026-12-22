@extends('layouts.app')

{{-- Paramètres de l'application : $settings provient de la table settings ; chaque clé devient un champ name="settings[clé]" traité en tableau par le contrôleur. --}}
@section('title', 'Paramètres')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <p class="text-sm font-semibold text-electric">Configuration</p>
            <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Paramètres de l'application</h1>
            <p class="mt-1 text-sm text-muted">Ces valeurs sont stockées dans MySQL et utilisées par SELLIO.</p>
        </div>

        {{-- PUT simulé via @method : seul GET/POST peut être envoyé directement par un formulaire HTML. --}}
        <form method="POST" action="{{ route('admin.settings.update') }}" class="card p-6" novalidate>
            @csrf
            @method('PUT')

            @if ($settings->isEmpty())
                <x-empty-state title="Aucun paramètre" message="Les paramètres apparaîtront après la première configuration." icon="fa-gear" />
            @else
                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- Les libellés sont déduits de la clé avec Str::headline : ajouter une clé en base crée automatiquement son champ. --}}
                    @foreach ($settings as $setting)
                        <div>
                            <label for="setting-{{ $setting->id }}" class="mb-2 block text-sm font-semibold capitalize">{{ Str::headline($setting->key) }}</label>
                            <input id="setting-{{ $setting->id }}" name="settings[{{ $setting->key }}]" type="text"
                                   value="{{ old('settings.'.$setting->key, $setting->value) }}" data-validate
                                   class="input-field">
                            <p class="mt-1 text-[10px] uppercase tracking-wider text-muted">{{ $setting->group }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>
@endsection
