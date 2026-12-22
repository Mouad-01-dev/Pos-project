@php
    $role = auth()->user()?->role?->slug;
    $actions = match ($role) {
        'admin' => [
            ['route' => 'admin.products.create', 'icon' => 'fa-plus', 'label' => 'Produit', 'hideOn' => ['admin.products.*', 'admin.categories.*']],
            ['route' => 'admin.users.create', 'icon' => 'fa-user-plus', 'label' => 'Utilisateur', 'hideOn' => ['admin.users.*']],
        ],
        'cashier' => [
            ['route' => 'cashier.pos', 'icon' => 'fa-cash-register', 'label' => 'Caisse', 'hideOn' => ['cashier.pos']],
        ],
        'stock_manager' => [
            ['route' => 'stock.movements.create', 'icon' => 'fa-arrow-right-arrow-left', 'label' => 'Mouvement', 'hideOn' => ['stock.movements.*']],
            ['route' => 'stock.products.create', 'icon' => 'fa-plus', 'label' => 'Produit', 'hideOn' => ['stock.products.*', 'stock.categories.*']],
        ],
        'client' => [
            ['route' => 'client.catalog.index', 'icon' => 'fa-store', 'label' => 'Catalogue', 'hideOn' => ['client.catalog.*']],
        ],
        default => [],
    };

    // Avoid showing a duplicate "add" action on pages that already have their own primary button.
    $actions = array_filter($actions, fn (array $action): bool => ! request()->routeIs($action['hideOn'] ?? []));
@endphp

<div class="floating-toolbar fixed bottom-5 left-1/2 z-40 flex -translate-x-1/2 items-center gap-1 rounded-2xl border border-line bg-white/95 p-2 shadow-2xl backdrop-blur dark:border-white/10 dark:bg-navy/95">
    @foreach ($actions as ['route' => $route, 'icon' => $icon, 'label' => $label])
        @if (Route::has($route))
            <a href="{{ route($route) }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold text-navy transition hover:bg-electric hover:text-white dark:text-white">
                <i class="fa-solid {{ $icon }}"></i>
                <span class="hidden sm:inline">{{ $label }}</span>
            </a>
        @endif
    @endforeach
    <button type="button" data-theme-toggle class="rounded-xl px-3 py-2 text-xs font-bold text-navy transition hover:bg-surface dark:text-white dark:hover:bg-white/10" aria-label="Changer de thème">
        <i class="fa-solid fa-circle-half-stroke"></i>
    </button>
</div>
