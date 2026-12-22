@php $user = auth()->user(); @endphp

<header class="sticky top-0 z-30 flex h-20 items-center gap-4 border-b border-line bg-white/90 px-4 backdrop-blur-xl dark:border-white/10 dark:bg-navy-deep/90 sm:px-6">
    <button type="button" data-sidebar-toggle class="rounded-xl border border-line p-2.5 text-navy transition hover:text-electric dark:border-white/10 dark:text-white lg:hidden" aria-label="Ouvrir le menu">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="min-w-0">
        <h2 class="truncate text-lg font-extrabold text-navy dark:text-white">@yield('title', 'SELLIO')</h2>
        <p class="hidden text-xs text-muted sm:block">{{ now()->translatedFormat('l d F Y') }}</p>
    </div>

    <div class="ml-auto flex items-center gap-2 sm:gap-3">
        @if ($alerts > 0)
            <a href="{{ auth()->user()->hasRole('admin') ? route('admin.stock.index', ['filter' => 'low']) : route('stock.alerts.index') }}"
               class="relative rounded-xl border border-amber-300 bg-amber-50 p-2.5 text-amber-600 transition hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10"
               title="Alertes stock">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-bold text-white">{{ $alerts }}</span>
            </a>
        @endif

        <button type="button" data-theme-toggle class="rounded-xl border border-line p-2.5 text-navy transition hover:text-electric dark:border-white/10 dark:text-white" aria-label="Changer de thème">
            <i class="fa-solid fa-moon"></i>
        </button>

        <div class="relative">
            <button type="button" data-dropdown-toggle="#user-menu" class="flex items-center gap-2 rounded-xl border border-line p-1.5 pr-3 transition hover:border-electric dark:border-white/10">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-electric text-sm font-bold text-white">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
                <span class="hidden text-left sm:block">
                    <span class="block truncate text-xs font-bold text-navy dark:text-white">{{ $user->name }}</span>
                    <span class="block text-[10px] uppercase tracking-wide text-muted">{{ $user->role?->name }}</span>
                </span>
                <i class="fa-solid fa-chevron-down text-xs text-muted"></i>
            </button>

            <div id="user-menu" data-dropdown-panel class="absolute right-0 mt-2 hidden w-56 rounded-2xl border border-line bg-white p-2 shadow-2xl dark:border-white/10 dark:bg-navy">
                <div class="border-b border-line px-3 py-2 dark:border-white/10">
                    <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                    <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                </div>
                @if ($user->hasRole('client'))
                    <a href="{{ route('client.profile.edit') }}" class="mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-sm hover:bg-surface dark:hover:bg-white/5">
                        <i class="fa-solid fa-user text-electric"></i> Mon profil
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10">
                        <i class="fa-solid fa-right-from-bracket"></i> Déconnexion
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
