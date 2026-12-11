{{-- Flash messages. In controllers: ->with('success', '…') / 'error' / 'warning' --}}
@php
    $types = [
        'success' => ['border-mint-500', 'text-mint-700', 'heroicon-o-check-circle'],
        'error' => ['border-danger-500', 'text-danger-700', 'heroicon-o-exclamation-circle'],
        'warning' => ['border-sun-500', 'text-sun-700', 'heroicon-o-exclamation-triangle'],
    ];
@endphp

<div class="pointer-events-none fixed right-4 top-4 z-[70] flex w-full max-w-sm flex-col gap-2" aria-live="polite">
    @foreach ($types as $key => [$border, $text, $icon])
        @if (session($key))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition x-cloak
                 class="pointer-events-auto flex items-start gap-3 rounded-xl border border-l-4 border-line {{ $border }} bg-white p-4 shadow-lg">
                <x-dynamic-component :component="$icon" class="size-5 shrink-0 {{ $text }}" />
                <p class="flex-1 text-sm font-semibold">{{ session($key) }}</p>
                <button type="button" x-on:click="show = false" aria-label="Dismiss" class="text-muted hover:text-ink">
                    <x-heroicon-o-x-mark class="size-4" />
                </button>
            </div>
        @endif
    @endforeach
</div>
