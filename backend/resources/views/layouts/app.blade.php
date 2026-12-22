<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="SELLIO — Application de point de vente">
    <title>@yield('title', 'SELLIO') — SELLIO</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', '../frontend/js/app.js'])
    @stack('styles')
</head>
<body class="theme-transition min-h-screen">
    @php
        $alerts = in_array(auth()->user()?->role?->slug, ['admin', 'stock_manager'], true)
            ? \App\Models\Product::lowStock()->count() + \App\Models\Product::outOfStock()->count()
            : 0;
    @endphp

    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">
            @include('partials.navbar')

            <main class="fade-in flex-1 p-4 sm:p-6 lg:p-8" id="main-content">
                @foreach (['success', 'error', 'info'] as $type)
                    @if (session($type))
                        <div hidden data-flash="{{ $type }}" data-message="{{ session($type) }}"></div>
                    @endif
                @endforeach

                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.floating-toolbar')

    <div id="toast-container" class="pointer-events-none fixed bottom-6 right-4 z-[100] flex flex-col items-end gap-3 sm:right-6"></div>

    <div id="loading-overlay" class="pointer-events-none fixed inset-0 z-[90] flex items-center justify-center bg-navy/20 opacity-0 backdrop-blur-sm transition-all duration-300 dark:bg-black/40">
        <div class="card flex flex-col items-center gap-4 px-8 py-6">
            <div class="h-10 w-10 animate-spin rounded-full border-4 border-electric/20 border-t-electric"></div>
            <p class="text-sm font-semibold" data-loading-label>Traitement en cours…</p>
            <div class="h-1.5 w-48 overflow-hidden rounded-full bg-surface dark:bg-white/10">
                <div class="h-full w-2/3 animate-pulse rounded-full bg-electric"></div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
