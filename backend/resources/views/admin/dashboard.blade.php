@extends('layouts.app')

{{-- Tableau de bord administrateur : le contrôleur fournit les compteurs du jour, les activités récentes et les données du graphique. --}}
@section('title', 'Tableau de bord')

@section('content')
    <div class="space-y-6">
        <div class="admin-reveal flex flex-wrap items-end justify-between gap-4" style="--delay: 0ms">
            <div>
                <p class="text-sm font-semibold text-electric">Vue d'ensemble</p>
                <h1 class="mt-1 text-2xl font-black text-navy dark:text-white">Bonjour, {{ auth()->user()->name }}</h1>
                <p class="mt-1 text-sm text-muted">Voici l'activité de votre commerce aujourd'hui.</p>
            </div>
            <a href="{{ route('admin.sales.index') }}" class="btn-secondary">
                <i class="fa-solid fa-chart-line"></i> Voir les ventes
            </a>
        </div>

        {{-- Bandeau de performance : cartes animées alimentées par les compteurs calculés dans le contrôleur. --}}
        <section class="space-y-3">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold uppercase tracking-wider text-muted">Performance du jour</h2>
                <span class="h-px flex-1 bg-line dark:bg-white/10"></span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-admin-stat-card label="Ventes aujourd'hui" :value="$todaySales" icon="fa-cash-register" tone="blue" hint="Transactions enregistrées" :delay="60" />
                <x-admin-stat-card label="CA du jour" :value="$todayRevenue" :decimals="2" suffix=" MAD" icon="fa-coins" tone="green" :delta="$revenueGrowth" hint="vs hier" :delay="120" />
                <x-admin-stat-card label="Panier moyen" :value="$averageBasket" :decimals="2" suffix=" MAD" icon="fa-basket-shopping" tone="navy" hint="Par vente finalisée" :delay="180" />
                <x-admin-stat-card label="Produit star" :value="$topProductQty" suffix=" pcs" icon="fa-crown" tone="amber" :hint="$topProductName" :delay="240" />
            </div>
        </section>

        {{-- Indicateurs de progression : les attributs data-count / data-progress sont animés par welcome.js. --}}
        <section class="card admin-reveal p-6" style="--delay: 300ms">
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <p class="text-sm font-bold text-navy dark:text-white">Taux de finalisation</p>
                        <p class="stat-count text-sm font-black text-emerald-600" data-count="{{ (float) $completionRate }}" data-suffix=" %">{{ $completionRate }} %</p>
                    </div>
                    <div class="stat-progress"><span data-progress="{{ (int) $completionRate }}"></span></div>
                    <p class="mt-2 text-xs text-muted">{{ $completedSales }} ventes finalisées sur {{ $sales }}</p>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <p class="text-sm font-bold text-navy dark:text-white">Santé du stock</p>
                        <p class="stat-count text-sm font-black text-electric" data-count="{{ (float) $stockHealth }}" data-suffix=" %">{{ $stockHealth }} %</p>
                    </div>
                    <div class="stat-progress"><span data-progress="{{ (int) $stockHealth }}"></span></div>
                    <p class="mt-2 text-xs text-muted">{{ $lowStock }} alertes faibles · {{ $outOfStock }} ruptures</p>
                </div>
            </div>
        </section>

        {{-- Raccourcis de navigation : chaque carte est cliquable et renvoie vers la gestion correspondante (filtre inclus pour le stock). --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin-stat-card label="Produits" :value="$products" icon="fa-box" tone="blue" :url="route('admin.products.index')" :delay="360" />
            <x-admin-stat-card label="Clients" :value="$clients" icon="fa-users" tone="navy" :url="route('admin.users.index', ['role' => 'client'])" :delay="400" />
            <x-admin-stat-card label="Caissiers" :value="$cashiers" icon="fa-user-tie" tone="green" :url="route('admin.users.index', ['role' => 'cashier'])" :delay="440" />
            <x-admin-stat-card label="Ventes" :value="$sales" icon="fa-receipt" tone="amber" :url="route('admin.sales.index')" :delay="480" />
            <x-stat-card label="Chiffre d'affaires" :value="money($revenue)" icon="fa-coins" tone="green" />
            <x-admin-stat-card label="Stock faible" :value="$lowStock" icon="fa-triangle-exclamation" tone="amber" :url="route('admin.stock.index', ['filter' => 'low'])" :delay="520" />
            <x-admin-stat-card label="Ruptures" :value="$outOfStock" icon="fa-circle-exclamation" tone="red" :url="route('admin.stock.index', ['filter' => 'out'])" :delay="560" />
            <x-admin-stat-card label="Activités" :value="\App\Models\ActivityLog::count()" icon="fa-clock-rotate-left" tone="navy" :url="route('admin.logs')" :delay="600" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Graphique : le partiel est rendu ici et peut être rechargé ensuite en AJAX grâce à data-chart-url. --}}
            <section class="card admin-reveal p-6 xl:col-span-2" style="--delay: 640ms">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-navy dark:text-white">Ventes des 7 derniers jours</h2>
                        <p class="text-xs text-muted">Chiffre d'affaires et transactions réels, actualisables</p>
                    </div>
                    <span class="badge bg-electric/10 text-electric"><i class="fa-solid fa-signal"></i> Données réelles</span>
                </div>

                <div id="admin-chart"
                     class="admin-chart"
                     data-chart-url="{{ route('admin.chart.fragment') }}"
                     data-range="7">
                    @include('admin.partials.sales-chart', ['series' => $chart, 'days' => 7])
                </div>
            </section>

            {{-- Dernières actions tracées dans activity_logs, avec un état vide si la table est vide. --}}
            <section class="card admin-reveal p-6" style="--delay: 700ms">
                <h2 class="mb-5 text-lg font-extrabold text-navy dark:text-white">Activités récentes</h2>
                <ul class="space-y-4">
                    @forelse ($activities as $activity)
                        <li class="flex gap-3 fade-in" style="animation-delay: {{ $loop->index * 50 }}ms">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-electric/10 text-electric">
                                <i class="fa-solid fa-clock"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold">{{ $activity->action }}</p>
                                <p class="truncate text-xs text-muted">{{ $activity->description }}</p>
                                <p class="mt-0.5 text-[10px] text-muted">{{ $activity->created_at?->diffForHumans() }}</p>
                            </div>
                        </li>
                    @empty
                        <li><x-empty-state title="Aucune activité" message="Les actions apparaîtront ici." icon="fa-clock" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Dernières transactions : la table utilise data-table pour le filtrage côté navigateur. --}}
        <section class="card admin-reveal overflow-hidden" style="--delay: 760ms">
            <div class="flex items-center justify-between border-b border-line px-6 py-4 dark:border-white/10">
                <h2 class="text-lg font-extrabold text-navy dark:text-white">Dernières transactions</h2>
                <a href="{{ route('admin.sales.index') }}" class="text-sm font-bold text-electric hover:underline">Tout voir</a>
            </div>

            @if ($recentSales->isEmpty())
                <x-empty-state title="Aucune vente" message="Les transactions enregistrées s'afficheront ici." icon="fa-receipt" :route="route('cashier.pos')" label="Ouvrir la caisse" />
            @else
                <div class="table-wrap">
                    <table class="data-table" data-table>
                        <thead>
                            <tr>
                                <th>Facture</th><th>Client</th><th>Caissier</th><th>Total</th><th>Date</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentSales as $sale)
                                <tr data-row>
                                    <td class="font-bold text-electric">{{ $sale->invoice_number }}</td>
                                    <td>{{ $sale->client?->name ?? 'Client anonyme' }}</td>
                                    <td>{{ $sale->cashier?->name }}</td>
                                    <td class="font-bold">{{ money($sale->total) }}</td>
                                    <td class="text-muted">{{ $sale->sold_at?->format('d/m/Y H:i') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.sales.show', $sale) }}" class="text-electric hover:underline">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
