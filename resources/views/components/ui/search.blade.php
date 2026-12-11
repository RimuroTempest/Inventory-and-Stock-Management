{{-- Filter bar: put extra filter controls (selects, dates) in the slot. --}}
@props(['name' => 'q', 'placeholder' => 'Search…'])

<form method="GET" role="search" {{ $attributes->merge(['class' => 'no-print flex flex-wrap items-center gap-3']) }}>
    <div class="relative min-w-52 flex-1">
        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
        <input type="search" name="{{ $name }}" value="{{ request($name) }}"
               placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
               class="w-full rounded-xl border border-line bg-white py-2.5 pl-10 pr-3.5 text-sm placeholder:text-muted focus:border-ink focus:outline-none focus:ring-2 focus:ring-brand-500/40">
    </div>
    {{ $slot }}
    <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
    @if (request()->query())
        <a href="{{ url()->current() }}" class="text-sm font-semibold text-ink/70 hover:text-ink">Reset</a>
    @endif
</form>
