@extends('layouts.guest')

@section('title', 'SELLIO — ' . __('welcome.create_account'))

@section('content')
<div class="relative min-h-screen overflow-hidden bg-[#102A43] px-4 py-8 text-white">
    <div class="absolute inset-0" aria-hidden="true">
        <img src="{{ asset('images/welcome-background.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover object-center">
        <div class="absolute inset-0 bg-[#102A43]/78"></div>
        <div class="absolute inset-0 bg-gradient-to-br from-[#102A43]/90 via-[#0B5DEB]/30 to-[#102A43]/85"></div>
    </div>

    <div class="relative z-10 mx-auto flex min-h-[calc(100vh-4rem)] w-full max-w-6xl flex-col">
        <header class="flex items-center justify-between gap-4 py-2">
            <a href="{{ route('welcome') }}" class="inline-flex items-center gap-3 rounded-2xl focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/40">
                <span class="inline-flex items-center justify-center rounded-2xl bg-white/95 p-2.5 shadow-lg ring-1 ring-white/40">
                    <img src="{{ asset('images/sellio-logo.png') }}" alt="SELLIO logo" class="h-10 w-auto sm:h-11">
                </span>
            </a>
            <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/15 focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/30">
                <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                {{ __('welcome.back') }}
            </a>
        </header>

        <main class="flex flex-1 items-center justify-center py-10">
            <div class="w-full max-w-lg rounded-[2rem] border border-white/15 bg-[#F3F6FA]/96 p-7 text-[#102A43] shadow-2xl backdrop-blur-xl sm:p-9">
                <p class="text-xs font-bold uppercase tracking-[0.22em] text-[#0B5DEB]">SELLIO</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ __('welcome.create_account') }}</h1>
                <p class="mt-2 text-sm text-slate-600">{{ __('welcome.login_subtitle') }}</p>

                @if ($errors->any())
                    <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4" novalidate>
                    @csrf
                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold">Name</label>
                        <input id="name" name="name" type="text" required value="{{ old('name') }}" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm text-[#102A43] shadow-sm outline-none transition focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10" placeholder="Your name">
                        @error('name') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold">{{ __('welcome.email') }}</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm text-[#102A43] shadow-sm outline-none transition focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10" placeholder="{{ __('welcome.email_placeholder') }}">
                        @error('email') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="mb-2 block text-sm font-semibold">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm text-[#102A43] shadow-sm outline-none transition focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10" placeholder="0600000000">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold">{{ __('welcome.password') }}</label>
                            <input id="password" name="password" type="password" required minlength="8" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm text-[#102A43] shadow-sm outline-none transition focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10" placeholder="{{ __('welcome.password_placeholder') }}">
                            @error('password') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-2 block text-sm font-semibold">Confirm password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm text-[#102A43] shadow-sm outline-none transition focus:border-[#0B5DEB] focus:ring-4 focus:ring-[#0B5DEB]/10" placeholder="{{ __('welcome.password_placeholder') }}">
                        </div>
                    </div>

                    <button type="submit" class="mt-2 inline-flex w-full items-center justify-center rounded-2xl bg-[#0B5DEB] px-6 py-4 text-sm font-bold text-white shadow-[0_14px_30px_-10px_rgba(11,93,235,0.7)] transition hover:-translate-y-0.5 hover:bg-[#1a6bff] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0B5DEB]/25">
                        {{ __('welcome.create_account') }}
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    <a href="{{ route('login') }}" class="font-semibold text-[#0B5DEB] hover:underline">{{ __('welcome.login') }}</a>
                </p>
            </div>
        </main>
    </div>
</div>
@endsection
