@extends('layouts.guest')

@section('title', 'SELLIO — ' . __('welcome.welcome_to'))

@section('content')
@php
    $openLogin = $openLogin ?? ($errors->any() || old('email'));
    $locale = app()->getLocale();
@endphp

<div id="welcome-app" class="relative min-h-screen overflow-hidden bg-[#102A43]" data-open-login="{{ $openLogin ? '1' : '0' }}">
    <!-- Background -->
    <div class="absolute inset-0" aria-hidden="true">
        <img src="{{ asset('images/welcome-background.jpg') }}" alt="" class="hero-bg absolute inset-0 h-full w-full object-cover object-center">
        <div class="absolute inset-0 bg-[#102A43]/72"></div>
        <div class="absolute inset-0 bg-gradient-to-br from-[#102A43]/90 via-[#0B5DEB]/35 to-[#102A43]/80"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#0A1D30] via-transparent to-[#102A43]/40"></div>
        <!-- animated ambient shapes -->
        <div class="ambient ambient-a absolute -left-24 top-24 h-72 w-72 rounded-full bg-[#0B5DEB]/25 blur-3xl"></div>
        <div class="ambient ambient-b absolute right-[-6rem] top-1/3 h-96 w-96 rounded-full bg-sky-400/15 blur-3xl"></div>
        <div class="ambient ambient-c absolute bottom-24 left-1/3 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(rgba(255,255,255,.12) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.12) 1px, transparent 1px); background-size: 56px 56px;"></div>
    </div>

    <!-- Header -->
    <header class="relative z-20 mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-5 py-5 sm:px-8 lg:px-10">
        <a href="{{ route('welcome') }}" class="group inline-flex items-center gap-3 rounded-2xl focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/40" aria-label="SELLIO home">
            <span class="logo-shell inline-flex items-center justify-center rounded-2xl bg-white/95 p-2.5 shadow-lg shadow-black/20 ring-1 ring-white/40 backdrop-blur">
                <img src="{{ asset('images/sellio-logo.png') }}" alt="SELLIO logo" class="h-10 w-auto sm:h-12">
            </span>
        </a>

        <div class="flex items-center gap-3">
            <div class="relative" id="lang-switcher">
                <label for="locale-select" class="sr-only">{{ __('welcome.language') }}</label>
                <div class="flex items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-3 py-2 shadow-lg shadow-black/10 backdrop-blur-md">
                    <svg class="h-4 w-4 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18zm0 0c2.5 0 4.5-4.03 4.5-9S14.5 3 12 3m0 18c-2.5 0-4.5-4.03-4.5-9S9.5 3 12 3m-7.5 9h15"/>
                    </svg>
                    <form method="POST" action="{{ route('locale.switch') }}" id="locale-form" class="m-0">
                        @csrf
                        <select id="locale-select" name="locale" data-locale-select class="cursor-pointer bg-transparent pe-1 text-sm font-semibold text-white outline-none [color-scheme:dark] [&>option]:text-[#102A43]">
                            <option value="fr" @selected($locale === 'fr')>{{ __('welcome.lang_fr') }}</option>
                            <option value="en" @selected($locale === 'en')>{{ __('welcome.lang_en') }}</option>
                            <option value="ar" @selected($locale === 'ar')>{{ __('welcome.lang_ar') }}</option>
                        </select>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero -->
    <main class="relative z-10 mx-auto flex min-h-[calc(100vh-96px)] w-full max-w-7xl flex-col items-center justify-center px-6 pb-28 pt-8 text-center sm:px-8 lg:px-10">
        <div class="hero-content max-w-4xl">
            <p class="reveal mb-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-bold tracking-[0.28em] text-sky-100 uppercase backdrop-blur-md" style="--delay: 0.05s">
                <span class="inline-block h-2 w-2 rounded-full bg-[#0B5DEB] shadow-[0_0_0_6px_rgba(11,93,235,0.18)]"></span>
                POS Platform
            </p>

            <div class="reveal mb-3" style="--delay: 0.12s">
                <span class="inline-block text-sm font-extrabold tracking-[0.45em] text-sky-200/90 sm:text-base">SELLIO</span>
            </div>

            <h1 class="reveal text-4xl font-extrabold leading-[1.05] tracking-tight text-white sm:text-5xl md:text-6xl lg:text-7xl" style="--delay: 0.2s">
                <span class="block">{{ __('welcome.welcome_to') }}</span>
            </h1>

            <p class="reveal mt-6 text-xl font-semibold text-sky-50/95 sm:text-2xl md:text-3xl" style="--delay: 0.32s">
                {{ __('welcome.tagline') }}
            </p>

            <p class="reveal mx-auto mt-5 max-w-2xl text-base leading-relaxed text-slate-200/90 sm:text-lg" style="--delay: 0.42s">
                {{ __('welcome.subtitle') }}
            </p>

            <div class="reveal mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row" style="--delay: 0.54s">
                <button id="get-started-btn" type="button" class="get-started-btn group relative inline-flex items-center gap-3 rounded-2xl bg-[#0B5DEB] px-8 py-4 text-sm font-extrabold tracking-[0.18em] text-white shadow-[0_20px_50px_-15px_rgba(11,93,235,0.75)] transition-all duration-300 hover:-translate-y-1 hover:bg-[#1a6bff] hover:shadow-[0_28px_60px_-15px_rgba(11,93,235,0.9)] focus:outline-none focus-visible:ring-4 focus-visible:ring-white/30 active:translate-y-0">
                    <span>{{ __('welcome.get_started') }}</span>
                    <svg class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                    </svg>
                    <span class="btn-glow absolute inset-0 -z-10 rounded-2xl bg-[#0B5DEB] blur-xl opacity-40 transition-opacity duration-300 group-hover:opacity-70"></span>
                </button>
                <div class="flex items-center gap-6 text-sm text-slate-200/80">
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>{{ __('welcome.secure_access') }}</span>
                </div>
            </div>

            <div class="reveal mt-14 grid grid-cols-1 gap-4 text-left sm:grid-cols-3 sm:text-center" style="--delay: 0.66s">
                <div class="feature-card rounded-2xl border border-white/10 bg-white/[0.06] px-5 py-4 backdrop-blur-md">
                    <div class="mb-2 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#0B5DEB]/20 text-sky-200">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                    </div>
                    <p class="font-semibold text-white">{{ __('welcome.secure_access') }}</p>
                </div>
                <div class="feature-card rounded-2xl border border-white/10 bg-white/[0.06] px-5 py-4 backdrop-blur-md">
                    <div class="mb-2 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#0B5DEB]/20 text-sky-200">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z"/></svg>
                    </div>
                    <p class="font-semibold text-white">{{ __('welcome.fast_checkout') }}</p>
                </div>
                <div class="feature-card rounded-2xl border border-white/10 bg-white/[0.06] px-5 py-4 backdrop-blur-md">
                    <div class="mb-2 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#0B5DEB]/20 text-sky-200">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
                    </div>
                    <p class="font-semibold text-white">{{ __('welcome.smart_stock') }}</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 px-6 pb-6 text-center text-xs text-slate-300/70 sm:px-8">
        <p>&copy; {{ date('Y') }} SELLIO. {{ __('welcome.rights') }}</p>
    </footer>

    <!-- Login overlay / bottom sheet -->
    <div id="login-overlay" class="login-overlay fixed inset-0 z-40 bg-[#0A1D30]/35 opacity-0 pointer-events-none" aria-hidden="true"></div>

    <section id="login-panel" class="login-panel fixed z-50 mx-auto max-h-[92vh] overflow-y-auto rounded-t-[2rem] border-t border-white/20 bg-[#F3F6FA]/96 shadow-[0_-25px_80px_rgba(0,0,0,0.45)] backdrop-blur-xl md:rounded-t-[2.5rem]" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="login-title" tabindex="-1">
        <div class="login-progress" aria-hidden="true"></div>
        <div class="mx-auto w-full max-w-xl px-6 pb-8 pt-4 sm:px-8 sm:pb-10">
            <!-- mobile handle -->
            <div class="mx-auto mb-4 flex justify-center">
                <span class="h-1.5 w-14 rounded-full bg-slate-300"></span>
            </div>

            <div class="mb-6 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.22em] text-[#0B5DEB]">SELLIO</p>
                    <h2 id="login-title" class="mt-2 text-2xl font-extrabold tracking-tight text-[#102A43] sm:text-3xl">{{ __('welcome.login_title') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('welcome.login_subtitle') }}</p>
                </div>
                <button id="close-login-btn" type="button" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-[#0B5DEB]/30 hover:text-[#0B5DEB] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/15" aria-label="{{ __('welcome.close_login') }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            @if ($errors->any())
                <div class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    <div>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form id="login-form" method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
                @csrf

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-[#102A43]">{{ __('welcome.email') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex w-12 items-center justify-center text-slate-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                        </span>
                        <input id="email" name="email" type="text" inputmode="email" autocomplete="username" required value="{{ old('email') }}"
                               class="peer w-full rounded-2xl border border-slate-200 bg-white py-3.5 ps-12 pe-4 text-sm text-[#102A43] shadow-sm outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10 @error('email') border-rose-300 ring-4 ring-rose-500/10 @enderror"
                               placeholder="{{ __('welcome.email_placeholder') }}">
                    </div>
                    @error('email') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-[#102A43]">{{ __('welcome.password') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex w-12 items-center justify-center text-slate-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        </span>
                        <input id="password" name="password" type="password" autocomplete="current-password" required data-password-ready="true"
                               class="w-full rounded-2xl border border-slate-200 bg-white py-3.5 ps-12 pe-12 text-sm text-[#102A43] shadow-sm outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10 @error('password') border-rose-300 ring-4 ring-rose-500/10 @enderror"
                               placeholder="{{ __('welcome.password_placeholder') }}">
                        <button type="button" id="toggle-password" class="absolute inset-y-0 end-0 flex w-12 items-center justify-center text-slate-400 transition hover:text-[#0B5DEB] focus:outline-none focus-visible:text-[#0B5DEB]" aria-label="{{ __('welcome.show_password') }}" aria-pressed="false" data-show-label="{{ __('welcome.show_password') }}" data-hide-label="{{ __('welcome.hide_password') }}">
                            <svg id="eye-icon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                            <svg id="eye-off-icon" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                    @error('password') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-slate-300 text-[#0B5DEB] focus:ring-[#0B5DEB]/30">
                        <span>{{ __('welcome.remember') }}</span>
                    </label>
                    <button type="button" id="forgot-toggle" class="text-sm font-semibold text-[#0B5DEB] transition hover:text-[#0847B5] hover:underline focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/15 rounded">
                        {{ __('welcome.forgot') }}
                    </button>
                </div>

                <p id="forgot-hint" class="hidden rounded-xl border border-sky-100 bg-sky-50 px-4 py-3 text-sm text-slate-600" aria-live="polite">
                    {{ __('welcome.forgot_hint') }}
                </p>

                <button type="submit" id="login-submit" data-idle-label="{{ __('welcome.login') }}" data-loading-label="{{ __('welcome.logging_in') }}" class="group relative inline-flex w-full items-center justify-center gap-3 rounded-2xl bg-[#0B5DEB] px-6 py-4 text-sm font-bold text-white shadow-[0_14px_30px_-10px_rgba(11,93,235,0.7)] transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#1a6bff] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/25 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-75">
                    <svg id="login-spinner" class="hidden h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span id="login-submit-label">{{ __('welcome.login') }}</span>
                </button>
            </form>

            <div class="mt-6 flex items-center justify-between gap-4 border-t border-slate-200 pt-5 text-sm">
                <p class="text-slate-500">{{ __('welcome.no_account') }}</p>
                <a href="{{ route('register') }}" class="font-semibold text-[#0B5DEB] transition hover:text-[#0847B5] hover:underline focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/15 rounded">
                    {{ __('welcome.create_account') }}
                </a>
            </div>

            <button type="button" id="back-to-welcome" class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-[#102A43] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/15 rounded">
                <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>{{ __('welcome.back') }}</span>
            </button>
        </div>
    </section>
</div>
@endsection
