@extends('layouts.app')

@section('title', 'Products')
@section('subtitle', 'Your inventory catalogue and current stock levels')

@section('actions')
    @can('admin')
        <x-ui.button href="{{ route('products.create') }}"><x-heroicon-o-plus class="size-4" /> Add product</x-ui.button>
    @endcan
@endsection

@section('content')
    <x-ui.search placeholder="Search name or SKU" class="mb-5">
        <x-ui.select name="category_id">
            <option value="">All categories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select name="stock">
            <option value="">Any stock level</option>
            <option value="low" @selected(request('stock') === 'low')>Low stock</option>
            <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
        </x-ui.select>
        <x-ui.select name="status">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </x-ui.select>
    </x-ui.search>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="heroicon-o-cube" title="No products found"
                          description="Add your first product, or adjust the search and filters." />
    @else
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th>Product</th><th>Category</th><th>Supplier</th>
                    <th class="text-right">Price</th><th class="text-right">Qty</th><th>Stock</th><th class="text-right">Actions</th>
                </tr>
            </x-slot:head>
            @foreach ($products as $p)
                <tr>
                    <td>
                        <a href="{{ route('products.show', $p) }}" class="font-semibold hover:underline">{{ $p->name }}</a>
                        <p class="text-xs text-muted">{{ $p->sku }} @if ($p->status->value === 'inactive') · Inactive @endif</p>
                    </td>
                    <td>
                        <span class="inline-flex items-center gap-2">
                            <span class="size-2.5 rounded-full" style="background-color: {{ $p->category->color }}"></span>{{ $p->category->name }}
                        </span>
                    </td>
                    <td>{{ $p->supplier?->name ?? '—' }}</td>
                    <td class="text-right tabular-nums">@peso($p->unit_price)</td>
                    <td class="text-right font-display text-base font-bold tabular-nums">{{ number_format($p->quantity) }}</td>
                    <td><x-ui.stock-badge :product="$p" /></td>
                    <td class="text-right">
                        <div class="flex justify-end gap-1">
                            <x-ui.button href="{{ route('products.show', $p) }}" variant="ghost" size="sm">View</x-ui.button>
                            @can('admin')
                                <x-ui.button href="{{ route('products.edit', $p) }}" variant="ghost" size="sm">Edit</x-ui.button>
                                <x-ui.button variant="ghost" size="sm" class="text-danger-700"
                                             x-on:click="$dispatch('open-modal', 'delete-product-{{ $p->id }}')">Delete</x-ui.button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :paginator="$products" />

        @can('admin')
            @foreach ($products as $p)
                <x-ui.confirm :name="'delete-product-'.$p->id" :action="route('products.destroy', $p)"
                              title="Delete product?" :message="'“'.$p->name.'” will be deleted. Products with stock history cannot be deleted; set them to inactive instead.'" />
            @endforeach
        @endcan
    @endif
@endsection
