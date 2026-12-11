{{-- Open with:  x-on:click="$dispatch('open-modal', 'my-modal')"
     Close with: x-on:click="open = false" (inside the modal) --}}
@props(['name', 'title', 'maxWidth' => 'max-w-lg'])

<div x-data="{ open: false }" x-cloak x-show="open"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
     x-on:keydown.escape.window="open = false"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4"
     role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title">

    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink/50" x-on:click="open = false"></div>

    <div x-show="open" x-transition class="relative w-full {{ $maxWidth }} rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-start justify-between gap-4">
            <h2 id="{{ $name }}-title" class="font-display text-xl font-bold">{{ $title }}</h2>
            <button type="button" x-on:click="open = false" aria-label="Close"
                    class="grid size-8 place-items-center rounded-lg hover:bg-ink/5">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>

        {{ $slot }}

        @isset($footer)
            <div class="mt-6 flex justify-end gap-2">{{ $footer }}</div>
        @endisset
    </div>
</div>
