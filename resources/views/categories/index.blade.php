@extends('layouts.app')

@section('title', 'Categories')
@section('subtitle', 'Group your products so they are easy to find and report on')

@section('actions')
    @can('admin')
        <x-ui.button href="{{ route('categories.create') }}"><x-heroicon-o-plus class="size-4" /> New category</x-ui.button>
    @endcan
@endsection

@section('content')
    @if ($categories->isEmpty())
        <x-ui.empty-state icon="heroicon-o-squares-2x2" title="No categories yet"
                          description="Create your first category, then add products to it.">
            @can('admin')
                <x-ui.button href="{{ route('categories.create') }}">Create a category</x-ui.button>
            @endcan
        </x-ui.empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($categories as $category)
                <article class="relative overflow-hidden rounded-2xl border border-line bg-white p-5 shadow-card">
                    <span class="absolute inset-x-0 top-0 h-1.5" style="background-color: {{ $category->color }}"></span>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl text-white" style="background-color: {{ $category->color }}">
                                <x-heroicon-o-tag class="size-6" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate font-display text-lg font-bold">{{ $category->name }}</h2>
                                <p class="text-sm text-muted">{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}</p>
                            </div>
                        </div>
                    </div>
                    <p class="mt-3 line-clamp-2 min-h-10 text-sm text-ink/70">{{ $category->description ?: 'No description.' }}</p>
                    <div class="mt-4 flex items-center gap-2">
                        <x-ui.button href="{{ route('categories.show', $category) }}" variant="secondary" size="sm">View products</x-ui.button>
                        @can('admin')
                            <x-ui.button href="{{ route('categories.edit', $category) }}" variant="ghost" size="sm">Edit</x-ui.button>
                            <x-ui.button variant="ghost" size="sm" class="ml-auto text-danger-700"
                                         x-on:click="$dispatch('open-modal', 'delete-category-{{ $category->id }}')">Delete</x-ui.button>
                        @endcan
                    </div>
                </article>

                @can('admin')
                    <x-ui.confirm :name="'delete-category-'.$category->id" :action="route('categories.destroy', $category)"
                                  title="Delete category?" :message="'“'.$category->name.'” will be deleted. This only works if it has no products.'" />
                @endcan
            @endforeach
        </div>
    @endif
@endsection
