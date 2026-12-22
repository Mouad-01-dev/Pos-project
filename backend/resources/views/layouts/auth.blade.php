<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Connexion') — SELLIO</title>
    @vite(['resources/css/app.css', '../frontend/js/app.js'])
    @stack('styles')
</head>
<body class="theme-transition min-h-screen bg-surface dark:bg-navy-deep">
    <div class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-navy p-12 text-white lg:flex">
            <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-electric/20 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-electric/10 blur-3xl"></div>

            <div class="relative z-10">
                <span class="brand-logo-panel"><img src="{{ asset('brand/sellio-logo-cropped.png') }}" alt="SELLIO" class="h-16 w-auto"></span>
            </div>

            <div class="relative z-10 max-w-lg">
                <h1 class="text-4xl font-black leading-tight">La caisse qui propulse votre commerce.</h1>
                <p class="mt-5 text-lg text-slate-300">
                    Ventes, stocks, clients et analyses réunis dans une seule interface pensée pour la vitesse.
                </p>
                <div class="mt-10 grid grid-cols-3 gap-4">
                    @foreach ([['fa-gauge-high', 'Pilotage'], ['fa-cash-register', 'Caisse rapide'], ['fa-boxes-stacked', 'Stocks temps réel']] as [$icon, $label])
                        <div class="elastic-out rounded-2xl border border-white/10 bg-white/5 p-4 text-center" style="animation-delay: {{ $loop->index * 90 }}ms">
                            <i class="fa-solid {{ $icon }} text-2xl text-sky-300"></i>
                            <p class="mt-2 text-sm font-semibold">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="relative z-10 text-sm text-slate-400">© {{ date('Y') }} SELLIO. Tous droits réservés.</p>
        </aside>

        <main class="flex flex-col">
            <div class="flex items-center justify-between p-6">
                <span class="brand-logo-panel lg:hidden"><img src="{{ asset('brand/sellio-logo-cropped.png') }}" alt="SELLIO" class="h-12 w-auto"></span>
                <button type="button" data-theme-toggle class="ml-auto rounded-xl border border-line bg-white p-3 text-navy shadow-sm transition hover:text-electric dark:border-white/10 dark:bg-white/5 dark:text-white" aria-label="Changer de thème">
                    <i class="fa-solid fa-moon"></i>
                </button>
            </div>

            <div class="flex flex-1 items-center justify-center px-6 pb-12">
                <div class="w-full max-w-md fade-in">
                    @foreach (['success', 'error', 'info'] as $type)
                        @if (session($type))
                            <div hidden data-flash="{{ $type }}" data-message="{{ session($type) }}"></div>
                        @endif
                    @endforeach

                    @yield('content')
                </div>
            </div>
        </main>
    </div>

    <div id="toast-container" class="pointer-events-none fixed bottom-6 right-4 z-[100] flex flex-col items-end gap-3"></div>
    <div id="loading-overlay" class="pointer-events-none fixed inset-0 z-[90] flex items-center justify-center bg-navy/20 opacity-0 backdrop-blur-sm transition-all duration-300">
        <div class="card flex flex-col items-center gap-4 px-8 py-6">
            <div class="h-10 w-10 animate-spin rounded-full border-4 border-electric/20 border-t-electric"></div>
            <p class="text-sm font-semibold" data-loading-label>Traitement en cours…</p>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
