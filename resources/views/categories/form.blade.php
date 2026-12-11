@extends('layouts.app')

@section('title', $category->exists ? 'Edit category' : 'New category')
@section('back', route('categories.index'))
@section('back_label', 'Categories')

@section('content')
    <form method="POST" data-loading
          action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}"
          class="max-w-xl space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <x-ui.input name="name" label="Name" :value="$category->name" required />

        <div x-data="{ color: @js(old('color', $category->color ?: '#F47F83')) }">
            <label for="color" class="mb-1.5 block text-sm font-semibold">Colour</label>
            <div class="flex items-center gap-3">
                <input type="color" id="color" name="color" x-model="color"
                       class="size-11 cursor-pointer rounded-xl border border-line bg-white p-1">
                <span class="font-mono text-sm text-muted" x-text="color"></span>
            </div>
            <p class="mt-1.5 text-sm text-muted">Shown on product lists and the dashboard chart.</p>
            @error('color') <p class="mt-1.5 text-sm text-danger-700">{{ $message }}</p> @enderror
        </div>

        <x-ui.textarea name="description" label="Description (optional)" :value="$category->description" />

        <div class="flex gap-2 pt-2">
            <x-ui.button type="submit">{{ $category->exists ? 'Save changes' : 'Create category' }}</x-ui.button>
            <x-ui.button href="{{ route('categories.index') }}" variant="secondary">Cancel</x-ui.button>
        </div>
    </form>
@endsection
