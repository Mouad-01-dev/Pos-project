@php
    $role = auth()->user()?->role?->slug;
    $menus = [
        'admin' => [
            ['Tableau de bord', 'admin.dashboard', 'fa-gauge-high'],
            ['Utilisateurs', 'admin.users.index', 'fa-users'],
            ['Produits', 'admin.products.index', 'fa-box'],
            ['Catégories', 'admin.categories.index', 'fa-layer-group'],
            ['Stocks', 'admin.stock.index', 'fa-warehouse'],
            ['Ventes', 'admin.sales.index', 'fa-cash-register'],
            ['Paramètres', 'admin.settings', 'fa-gear'],
            ['Journaux', 'admin.logs', 'fa-clock-rotate-left'],
        ],
        'cashier' => [
            ['Tableau de bord', 'cashier.dashboard', 'fa-gauge-high'],
            ['Caisse POS', 'cashier.pos', 'fa-cash-register'],
            ['Mes ventes', 'cashier.sales.index', 'fa-receipt'],
        ],
        'stock_manager' => [
            ['Tableau de bord', 'stock.dashboard', 'fa-gauge-high'],
            ['Produits', 'stock.products.index', 'fa-box'],
            ['Catégories', 'stock.categories.index', 'fa-layer-group'],
            ['Mouvements', 'stock.movements.index', 'fa-arrow-right-arrow-left'],
            ['Alertes', 'stock.alerts.index', 'fa-triangle-exclamation'],
            ['Demande', 'stock.demand', 'fa-fire'],
        ],
        'client' => [
            ['Tableau de bord', 'client.dashboard', 'fa-gauge-high'],
            ['Catalogue', 'client.catalog.index', 'fa-store'],
            ['Mes achats', 'client.purchases.index', 'fa-bag-shopping'],
            ['Mon profil', 'client.profile.edit', 'fa-user'],
        ],
    ];
    $items = $menus[$role] ?? [];
@endphp

<aside data-sidebar class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-300 dark:border-white/10 dark:bg-navy-deep lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:translate-x-0">
    <div class="flex h-24 items-center justify-between px-6">
        <a href="{{ url('/') }}" class="flex items-center gap-3">
            <span class="brand-logo-panel"><img src="{{ asset('brand/sellio-logo-cropped.png') }}" alt="SELLIO" class="h-16 w-auto"></span>
        </a>
        <button type="button" data-sidebar-close class="text-xl text-muted lg:hidden" aria-label="Fermer le menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-4">
        <p class="mb-3 px-3 text-xs font-bold uppercase tracking-widest text-muted">Espace {{ Str::headline(str_replace('_', ' ', $role ?? '')) }}</p>

        @foreach ($items as [$label, $route, $icon])
            @if (Route::has($route))
                <a href="{{ route($route) }}"
                   class="group flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition-all duration-300 {{ request()->routeIs($route) || request()->routeIs($route.'.*') ? 'bg-electric text-white shadow-lg shadow-electric/25' : 'text-muted hover:bg-surface hover:text-electric dark:hover:bg-white/5' }}">
                    <i class="fa-solid {{ $icon }} w-5 text-center"></i>
                    <span>{{ $label }}</span>
                    <i class="fa-solid fa-chevron-right ml-auto text-xs opacity-0 transition group-hover:opacity-100"></i>
                </a>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-line p-4 dark:border-white/10">
        <div class="rounded-2xl bg-gradient-to-br from-navy to-electric p-4 text-white">
            <p class="text-xs uppercase tracking-widest text-white/60">Besoin d'aide ?</p>
            <p class="mt-1 text-sm font-semibold">SELLIO Support</p>
            <p class="mt-1 text-xs text-white/70">support@sellio.test</p>
        </div>
    </div>
</aside>

<div data-sidebar-backdrop class="pointer-events-none fixed inset-0 z-40 bg-navy/50 opacity-0 backdrop-blur-sm transition-opacity duration-300 lg:hidden"></div>
