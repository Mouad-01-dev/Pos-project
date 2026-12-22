@extends('layouts.app')

{{-- Journal d'activité : $logs est une liste paginée de ActivityLog, consultable en lecture seule. --}}
@section('title', 'Journaux d’activité')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-sm font-semibold text-electric"> traçabilité</p>
            <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Historique des activités</h1>
        </div>

        <section class="card overflow-hidden">
            @if ($logs->isEmpty())
                <x-empty-state title="Aucun journal" message="Les actions des utilisateurs seront tracées ici." icon="fa-clock-rotate-left" />
            @else
                {{-- Recherche instantanée côté navigateur, pilotée par data-table-search. --}}
                <div class="border-b border-line p-4 dark:border-white/10">
                    <input id="logs-search" type="search" data-table-search class="input-field max-w-sm" placeholder="Filtrer les activités…">
                </div>
                {{-- « Système » s'affiche quand l'action n'est pas liée à un utilisateur connecté (tâche automatique ou compte supprimé). --}}
                <div class="table-wrap">
                    <table class="data-table" data-table data-search-target="#logs-search">
                        <thead>
                            <tr>
                                <th>Action</th><th>Module</th><th>Utilisateur</th><th>Description</th><th>IP</th><th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr data-row class="swipe-row">
                                    <td class="row-content font-bold text-electric">{{ $log->action }}</td>
                                    <td class="row-content">{{ $log->module ?? '—' }}</td>
                                    <td class="row-content">{{ $log->user?->name ?? 'Système' }}</td>
                                    <td class="row-content text-muted">{{ $log->description ?? '—' }}</td>
                                    <td class="row-content text-muted">{{ $log->ip }}</td>
                                    <td class="row-content text-muted">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line p-4 dark:border-white/10">{{ $logs->links() }}</div>
            @endif
        </section>
    </div>
@endsection
