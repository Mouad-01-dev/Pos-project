@props(['label', 'value', 'icon' => 'fa-chart-simple', 'tone' => 'blue', 'url' => null, 'hint' => null])

@php
    $tones = [
        'blue' => 'bg-electric/10 text-electric',
        'navy' => 'bg-navy/10 text-navy dark:bg-white/10 dark:text-white',
        'green' => 'bg-emerald-500/10 text-emerald-600',
        'red' => 'bg-rose-500/10 text-rose-600',
        'amber' => 'bg-amber-500/10 text-amber-600',
    ];
    $toneClass = $tones[$tone] ?? $tones['blue'];
@endphp

@if ($url)
<a href="{{ $url }}" class="card group block p-5 transition-all duration-300 hover:-translate-y-1 hover:border-electric hover:shadow-xl fade-in">
@else
<div class="card p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl fade-in">
@endif
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="truncate text-xs font-bold uppercase tracking-wider text-muted">{{ $label }}</p>
            <p class="mt-2 text-3xl font-black tracking-tight text-navy dark:text-white">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
            @endif
        </div>
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $toneClass }} transition-transform duration-300 group-hover:scale-110">
            <i class="fa-solid {{ $icon }} text-xl"></i>
        </span>
    </div>
@if ($url)
</a>
@else
</div>
@endif
