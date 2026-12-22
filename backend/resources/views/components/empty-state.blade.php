@props(['title' => 'Aucune donnée', 'message' => 'Commencez par créer un nouvel élément.', 'icon' => 'fa-inbox', 'route' => null, 'label' => 'Créer'])

<div class="flex flex-col items-center justify-center px-6 py-14 text-center fade-in" data-empty-state>
    <div class="elastic-out flex h-20 w-20 items-center justify-center rounded-full bg-electric/10 text-3xl text-electric">
        <i class="fa-solid {{ $icon }}"></i>
    </div>
    <h3 class="mt-5 text-lg font-bold text-navy dark:text-white">{{ $title }}</h3>
    <p class="mt-1 max-w-sm text-sm text-muted">{{ $message }}</p>
    @if ($route && Route::has($route))
        <a href="{{ route($route) }}" class="btn-primary mt-5">
            <i class="fa-solid fa-plus"></i> {{ $label }}
        </a>
    @endif
</div>
