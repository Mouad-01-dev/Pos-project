<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SELLIO')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/css/welcome.css', '../frontend/js/app.js', '../frontend/js/guest/welcome.js'])
    @stack('styles')
</head>
<body class="min-h-screen overflow-x-hidden bg-[#102A43] font-['Manrope',ui-sans-serif,system-ui,sans-serif] text-white antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
