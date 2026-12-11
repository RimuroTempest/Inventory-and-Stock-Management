@extends('layouts.app')

@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('back', $product->exists ? route('products.show', $product) : route('products.index'))
@section('back_label', $product->exists ? $product->name : 'Products')

@section('content')
    <form method="POST" data-loading
          action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
          class="max-w-3xl space-y-6">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <section class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
            <h2 class="font-display text-xl font-bold">Basic information</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" label="Product name" :value="$product->name" required />
                <x-ui.input name="sku" label="SKU / product code" :value="$product->sku" required />
                <x-ui.select name="category_id" label="Category">
                    <option value="">Choose a category…</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((string) old('category_id', $product->category_id) === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="supplier_id" label="Supplier (optional)">
                    <option value="">No supplier</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected((string) old('supplier_id', $product->supplier_id) === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <x-ui.textarea name="description" label="Description (optional)" :value="$product->description" />
        </section>

        <section class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
            <h2 class="font-display text-xl font-bold">Pricing and stock</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="unit_price" type="number" step="0.01" min="0" label="Selling price (₱)" :value="$product->unit_price" required />
                <x-ui.input name="cost_price" type="number" step="0.01" min="0" label="Cost price (₱)" :value="$product->cost_price" hint="Used for inventory valuation." required />
                @unless ($product->exists)
                    <x-ui.input name="quantity" type="number" min="0" step="1" label="Opening quantity" :value="0" hint="Recorded as an opening-stock transaction." required />
                @endunless
                <x-ui.input name="reorder_level" type="number" min="0" step="1" label="Reorder level" :value="$product->reorder_level" hint="Low-stock alerts start at or below this number." required />
                <x-ui.select name="status" label="Status">
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $product->status?->value ?? 'active') === $value)>{{ $label }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            @if ($product->exists)
                <x-ui.alert tone="info">
                    Quantity on hand is <strong>{{ number_format($product->quantity) }}</strong>. To change it, record a
                    <a class="font-semibold underline" href="{{ route('stock.create', ['product' => $product->id]) }}">stock transaction</a>
                    so the history stays accurate.
                </x-ui.alert>
            @endif
        </section>

        <div class="flex gap-2">
            <x-ui.button type="submit">{{ $product->exists ? 'Save changes' : 'Create product' }}</x-ui.button>
            <x-ui.button href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}" variant="secondary">Cancel</x-ui.button>
        </div>
    </form>
@endsection
