@props(['tone' => 'info', 'title' => null])

@php
    $tones = [
        'info' => ['box' => 'border-info-500/30 bg-info-50 text-info-700', 'icon' => 'heroicon-o-information-circle'],
        'success' => ['box' => 'border-mint-500/40 bg-mint-50 text-mint-700', 'icon' => 'heroicon-o-check-circle'],
        'warning' => ['box' => 'border-sun-500/40 bg-sun-50 text-sun-700', 'icon' => 'heroicon-o-exclamation-triangle'],
        'danger' => ['box' => 'border-danger-500/30 bg-danger-50 text-danger-700', 'icon' => 'heroicon-o-exclamation-circle'],
    ];
    $t = $tones[$tone] ?? $tones['info'];
@endphp

<div role="alert" {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl border p-4 text-sm '.$t['box']]) }}>
    <x-dynamic-component :component="$t['icon']" class="mt-0.5 size-5 shrink-0" />
    <div>
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
