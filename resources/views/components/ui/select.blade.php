@props(['label' => null, 'name'])

<div>
    @if ($label)
        <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
    @endif

    <select id="{{ $name }}" name="{{ $name }}"
            @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => 'w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-brand-500/40 '.($errors->has($name) ? 'border-danger-500' : 'border-line')]) }}>
        {{ $slot }}
    </select>

    @error($name)
        <p class="mt-1.5 text-sm text-danger-700">{{ $message }}</p>
    @enderror
</div>
