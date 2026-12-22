@extends('layouts.auth')

@section('title', __('welcome.login'))

@section('content')
    <div class="card p-8 shadow-xl">
        <div class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.25em] text-electric">SELLIO</p>
            <h1 class="mt-2 text-3xl font-black text-navy dark:text-white">{{ __('welcome.login_title') }}</h1>
            <p class="mt-2 text-sm text-muted">{{ __('welcome.login_subtitle') }}</p>
        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 fade-in">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
            @csrf
            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-navy dark:text-slate-200">{{ __('welcome.email') }}</label>
                <input id="email" name="email" type="email" autocomplete="username" required autofocus
                       value="{{ old('email') }}" class="input-field @error('email') is-invalid @enderror"
                       placeholder="{{ __('welcome.email_placeholder') }}">
                @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-navy dark:text-slate-200">{{ __('welcome.password') }}</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       class="input-field @error('password') is-invalid @enderror" placeholder="{{ __('welcome.password_placeholder') }}">
                @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-line text-electric focus:ring-electric">
                {{ __('welcome.remember') }}
            </label>
            <button type="submit" class="btn-primary w-full py-3 text-base">{{ __('welcome.login') }}</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">
            <a href="{{ route('welcome') }}" class="font-semibold text-electric hover:underline">← {{ __('welcome.back') }}</a>
        </p>
    </div>
@endsection
