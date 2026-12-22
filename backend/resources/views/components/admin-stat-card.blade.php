@props([
    'label',
    'value' => 0,
    'icon' => 'fa-chart-simple',
    'tone' => 'blue',
    'suffix' => '',
    'prefix' => '',
    'decimals' => 0,
    'hint' => null,
    'delta' => null,
    'url' => null,
    'delay' => 0,
])

@php
    $tones = [
        'blue' => 'bg-electric/10 text-electric',
        'navy' => 'bg-navy/10 text-navy dark:bg-white/10 dark:text-white',
        'green' => 'bg-emerald-500/10 text-emerald-600',
        'red' => 'bg-rose-500/10 text-rose-600',
        'amber' => 'bg-amber-500/10 text-amber-600',
    ];
    $toneClass = $tones[$tone] ?? $tones['blue'];
    $deltaClass = $delta >= 0 ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600';
    $deltaIcon = $delta >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down';
@endphp

@if ($url)
<a href="{{ $url }}" class="card admin-reveal group block p-5 transition-all duration-300 hover:-translate-y-1 hover:border-electric hover:shadow-xl" style="--delay: {{ (int) $delay }}ms">
@else
<div class="card admin-reveal p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl" style="--delay: {{ (int) $delay }}ms">
@endif
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="truncate text-xs font-bold uppercase tracking-wider text-muted">{{ $label }}</p>
            <p class="stat-count mt-2 text-3xl font-black tracking-tight text-navy dark:text-white"
               data-count="{{ (float) $value }}"
               data-decimals="{{ (int) $decimals }}"
               data-prefix="{{ $prefix }}"
               data-suffix="{{ $suffix }}">{{ $prefix }}{{ $value }}{{ $suffix }}</p>

            <div class="mt-2 flex flex-wrap items-center gap-2">
                @if ($delta !== null)
                    <span class="badge {{ $deltaClass }}">
                        <i class="fa-solid {{ $deltaIcon }}"></i>
                        {{ number_format(abs((float) $delta), 1, ',', ' ') }} %
                    </span>
                @endif
                @if ($hint)
                    <span class="text-xs text-muted">{{ $hint }}</span>
                @endif
            </div>
        </div>

        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $toneClass }} transition-transform duration-300 group-hover:scale-110 group-hover:rotate-6">
            <i class="fa-solid {{ $icon }} text-xl"></i>
        </span>
    </div>
@if ($url)
</a>
@else
</div>
@endif
