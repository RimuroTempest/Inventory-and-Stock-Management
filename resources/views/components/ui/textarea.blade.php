@props(['label' => null, 'name', 'value' => null, 'hint' => null])

<div>
    @if ($label)
        <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
    @endif

    <textarea id="{{ $name }}" name="{{ $name }}" rows="3"
              @if ($errors->has($name)) aria-invalid="true" @endif
              {{ $attributes->merge(['class' => 'w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm placeholder:text-muted focus:border-ink focus:outline-none focus:ring-2 focus:ring-brand-500/40 '.($errors->has($name) ? 'border-danger-500' : 'border-line')]) }}>{{ old($name, $value) }}</textarea>

    @error($name)
        <p class="mt-1.5 text-sm text-danger-700">{{ $message }}</p>
    @else
        @if ($hint)
            <p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
        @endif
    @enderror
</div>
