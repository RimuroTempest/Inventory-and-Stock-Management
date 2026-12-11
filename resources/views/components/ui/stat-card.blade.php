@props(['label', 'value' => null, 'icon', 'tone' => 'brand', 'hint' => null])

@php
    $tones = [
        'brand' => ['card' => 'bg-white', 'chip' => 'bg-brand-100 text-brand-700', 'blob' => 'bg-brand-50', 'value' => 'text-ink', 'label' => 'text-muted', 'hint' => 'text-muted'],
        'info' => ['card' => 'bg-white', 'chip' => 'bg-info-50 text-info-700', 'blob' => 'bg-info-50', 'value' => 'text-ink', 'label' => 'text-muted', 'hint' => 'text-muted'],
        'mint' => ['card' => 'bg-white', 'chip' => 'bg-mint-100 text-mint-700', 'blob' => 'bg-mint-50', 'value' => 'text-ink', 'label' => 'text-muted', 'hint' => 'text-muted'],
        'sun' => ['card' => 'bg-white', 'chip' => 'bg-sun-100 text-sun-700', 'blob' => 'bg-sun-50', 'value' => 'text-ink', 'label' => 'text-muted', 'hint' => 'text-muted'],
        'danger' => ['card' => 'bg-white', 'chip' => 'bg-danger-50 text-danger-700', 'blob' => 'bg-danger-50', 'value' => 'text-ink', 'label' => 'text-muted', 'hint' => 'text-muted'],
        'ink' => ['card' => 'bg-ink', 'chip' => 'bg-white/10 text-sun-500', 'blob' => 'bg-white/5', 'value' => 'text-white', 'label' => 'text-white/70', 'hint' => 'text-white/60'],
    ];
    $t = $tones[$tone] ?? $tones['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl border border-line p-5 shadow-card '.$t['card']]) }}>
    <span class="absolute -right-8 -top-8 size-28 rounded-full {{ $t['blob'] }}"></span>
    <div class="relative flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-semibold {{ $t['label'] }}">{{ $label }}</p>
            <p class="mt-2 font-display text-4xl font-bold tabular-nums {{ $t['value'] }}">{{ $value ?? '—' }}</p>
            @if ($hint)
                <p class="mt-1 text-xs {{ $t['hint'] }}">{{ $hint }}</p>
            @endif
        </div>
        <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $t['chip'] }}">
            <x-dynamic-component :component="$icon" class="size-6" />
        </span>
    </div>
</div>
