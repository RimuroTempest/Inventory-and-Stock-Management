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

        @if (! $product->exists && ($duplicate ?? null))
            @php
                $opening = (int) old('quantity', 0);
                $bySku = $duplicateReason === 'sku';
            @endphp
            <section role="alert" class="rounded-xl border border-l-4 border-line border-l-brand-500 bg-brand-50 p-5">
                <h2 class="font-display text-lg font-bold">
                    {{ $bySku ? 'This SKU is already in your inventory' : 'A product with this name already exists' }}
                </h2>
                <p class="mt-1 text-sm text-ink/80">
                    {{ $bySku
                        ? 'SKUs must be unique, so a second copy cannot be created. You can add the quantity you entered to the existing product instead.'
                        : 'It may be the same item. Add to the existing stock, or confirm this is a different product.' }}
                </p>

                <a href="{{ route('products.show', $duplicate) }}" target="_blank" rel="noopener"
                   class="mt-4 flex items-center justify-between gap-4 rounded-lg border border-line bg-white p-4 hover:border-ink">
                    <span class="min-w-0">
                        <span class="block truncate font-semibold">{{ $duplicate->name }}</span>
                        <span class="block text-xs text-muted">{{ $duplicate->sku }} · {{ $duplicate->category->name }}
                            @if ($duplicate->status->value === 'inactive') · Inactive @endif</span>
                    </span>
                    <span class="text-right">
                        <span class="block font-display text-2xl font-bold tabular-nums">{{ number_format($duplicate->quantity) }}</span>
                        <span class="block text-xs text-muted">on hand</span>
                    </span>
                </a>

                @if ($duplicate->status->value === 'inactive')
                    <p class="mt-3 text-sm text-ink/80">This product is inactive. Merging adds the stock, but you will need to set it to active (Edit) before recording more movements.</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="submit" name="duplicate_action" value="merge"
                            class="inline-flex items-center rounded-xl bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink/85">
                        {{ $opening > 0 ? 'Add '.number_format($opening).' to existing stock' : 'Use the existing product' }}
                    </button>
                    @unless ($bySku)
                        <button type="submit" name="duplicate_action" value="create"
                                class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold hover:border-ink">
                            Create as a separate product
                        </button>
                    @endunless
                </div>
                <p class="mt-3 text-xs text-muted">Or change the name or SKU below and save again.</p>
            </section>
        @endif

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
