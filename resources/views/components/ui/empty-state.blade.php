@props(['icon' => 'heroicon-o-inbox', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-2xl border border-dashed border-line bg-white px-6 py-12 text-center']) }}>
    <span class="mb-4 grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700">
        <x-dynamic-component :component="$icon" class="size-7" />
    </span>
    <h3 class="font-display text-lg font-bold">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
