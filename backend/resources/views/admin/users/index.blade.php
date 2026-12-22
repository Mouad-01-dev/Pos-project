@extends('layouts.app')

{{-- Gestion des utilisateurs : $users est un paginateur et $roles alimente le filtre par rôle. --}}
@section('title', 'Utilisateurs')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-electric">Administration</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Gestion des utilisateurs</h1>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn-primary whitespace-nowrap">
                <i class="fa-solid fa-user-plus"></i> Nouvel utilisateur
            </a>
        </div>

        {{-- Filtre GET : les paramètres restent dans l'URL et sont donc conservés par la pagination. --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="card flex flex-wrap gap-3 p-4">
            <input type="search" name="q" value="{{ request('q') }}" class="input-field max-w-xs" placeholder="Nom ou e-mail…">
            <select name="role" class="input-field max-w-xs">
                <option value="">Tous les rôles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Filtrer</button>
        </form>

        {{-- Barre d'actions groupées : JavaScript l'affiche quand des cases sont cochées et remplace __ID__ par l'identifiant de chaque utilisateur. --}}
        <div data-bulk-bar class="hidden sticky top-20 z-20 flex-wrap items-center gap-3 rounded-2xl border border-electric/30 bg-white px-4 py-3 shadow-xl dark:bg-navy">
            <span class="text-sm font-bold text-electric"><span data-bulk-count>0</span> sélectionné(s)</span>
            <button type="button" data-bulk-delete-confirm data-bulk-delete="{{ route('admin.users.destroy', '__ID__') }}" class="hold-btn btn-danger">
                <span class="hold-fill"></span><i class="fa-solid fa-trash"></i> Supprimer
            </button>
            <button type="button" data-bulk-clear class="btn-secondary">Annuler</button>
        </div>

        {{-- Tableau : data-table active la recherche instantanée et data-row-check / data-select-all la sélection multiple. --}}
        <section class="card overflow-hidden">
            @if ($users->isEmpty())
                <x-empty-state title="Aucun utilisateur" message="Créez un compte pour commencer." icon="fa-users" :route="route('admin.users.create')" label="Créer un compte" />
            @else
                <div class="border-b border-line p-4 dark:border-white/10">
                    <input id="users-search" type="search" data-table-search class="input-field max-w-sm" placeholder="Filtrer ce tableau…">
                </div>
                <div class="table-wrap">
                    <table class="data-table" data-table data-search-target="#users-search" data-bulk-delete="{{ route('admin.users.destroy', '__ID__') }}">
                        <thead>
                            <tr>
                                <th><input type="checkbox" data-select-all class="h-4 w-4 accent-electric"></th>
                                <th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr data-row class="swipe-row">
                                    <td class="row-content"><input type="checkbox" data-row-check value="{{ $user->id }}" class="h-4 w-4 accent-electric"></td>
                                    <td class="row-content font-bold">{{ $user->name }}</td>
                                    <td class="row-content text-muted">{{ $user->email }}</td>
                                    <td class="row-content"><span class="badge bg-electric/10 text-electric">{{ $user->role?->name ?? '—' }}</span></td>
                                    <td class="row-content">
                                        <span class="badge {{ $user->is_active ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600' }}">
                                            {{ $user->is_active ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="row-content relative">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.users.edit', $user) }}" class="text-electric" title="Modifier"><i class="fa-solid fa-pen"></i></a>
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-rose-600" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                        {{-- Actions mobiles : révélées par un swipe sur la ligne, en complément des actions desktop. --}}
                                        <div class="swipe-actions">
                                            <a href="{{ route('admin.users.edit', $user) }}" class="rounded-lg bg-electric px-3 py-1 text-xs text-white"><i class="fa-solid fa-pen"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{-- Liens de pagination générés par Laravel, avec conservation des filtres via le contrôleur. --}}
                <div class="border-t border-line p-4 dark:border-white/10">{{ $users->links() }}</div>
            @endif
        </section>
    </div>
@endsection
