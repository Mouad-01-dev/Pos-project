@props(['value' => 0, 'color' => 'bg-electric'])

@php $value = max(0, min(100, (int) $value)); @endphp

<div class="h-2 w-full overflow-hidden rounded-full bg-surface dark:bg-white/10" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100">
    <div class="progress-fill h-full rounded-full {{ $color }}" style="width: {{ $value }}%"></div>
</div>
