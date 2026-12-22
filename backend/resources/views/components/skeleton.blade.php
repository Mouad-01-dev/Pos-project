@props(['lines' => 3])

@php
    $widths = ['w-full', 'w-3/4', 'w-5/6', 'w-1/2'];
@endphp

<div {{ $attributes->merge(['class' => 'space-y-3']) }} data-skeleton>
    @foreach (range(1, max(1, min(6, $lines))) as $line)
        <div class="skeleton h-4 {{ $widths[($line - 1) % count($widths)] }}"></div>
    @endforeach
</div>
