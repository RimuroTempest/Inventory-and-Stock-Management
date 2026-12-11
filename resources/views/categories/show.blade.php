@extends('layouts.app')

@section('title', $category->name)
@section('subtitle', $category->description ?: 'Products in this category')
@section('back', route('categories.index'))
@section('back_label', 'Categories')

@section('actions')
    @can('admin')
        <x-ui.button href="{{ route('categories.edit', $category) }}" variant="secondary">Edit</x-ui.button>
        <x-ui.button href="{{ route('products.create') }}"><x-heroicon-o-plus class="size-4" /> Add product</x-ui.button>
    @endcan
@endsection

@section('content')
    @if ($products->isEmpty())
        <x-ui.empty-state icon="heroicon-o-cube" title="No products in this category" description="Products you assign to this category will be listed here." />
    @else
        <x-ui.table>
            <x-slot:head>
                <tr><th>Product</th><th>Supplier</th><th class="text-right">Price</th><th class="text-right">Qty</th><th>Stock</th></tr>
            </x-slot:head>
            @foreach ($products as $p)
                <tr>
                    <td><a href="{{ route('products.show', $p) }}" class="font-semibold hover:underline">{{ $p->name }}</a><p class="text-xs text-muted">{{ $p->sku }}</p></td>
                    <td>{{ $p->supplier?->name ?? '—' }}</td>
                    <td class="text-right tabular-nums">@peso($p->unit_price)</td>
                    <td class="text-right font-semibold tabular-nums">{{ number_format($p->quantity) }}</td>
                    <td><x-ui.stock-badge :product="$p" /></td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :paginator="$products" />
    @endif
@endsection
