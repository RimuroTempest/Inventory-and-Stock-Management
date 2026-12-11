@extends('layouts.app')

@section('title', $product->name)
@section('subtitle', $product->sku.' · '.$product->category->name)
@section('back', route('products.index'))
@section('back_label', 'Products')

@section('actions')
    @if ($product->status->value === 'active')
        <x-ui.button href="{{ route('stock.create', ['type' => 'in', 'product' => $product->id]) }}" variant="mint"><x-heroicon-o-arrow-down-tray class="size-4" /> Stock in</x-ui.button>
        <x-ui.button href="{{ route('stock.create', ['type' => 'out', 'product' => $product->id]) }}"><x-heroicon-o-arrow-up-tray class="size-4" /> Stock out</x-ui.button>
    @endif
    @can('admin')
        <x-ui.button href="{{ route('products.edit', $product) }}" variant="secondary">Edit</x-ui.button>
    @endcan
@endsection

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
            <p class="text-sm font-semibold text-muted">On hand</p>
            <p class="mt-2 font-display text-4xl font-bold tabular-nums">{{ number_format($product->quantity) }}</p>
            <div class="mt-2"><x-ui.stock-badge :product="$product" /></div>
        </div>
        <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
            <p class="text-sm font-semibold text-muted">Reorder level</p>
            <p class="mt-2 font-display text-4xl font-bold tabular-nums">{{ number_format($product->reorder_level) }}</p>
        </div>
        <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
            <p class="text-sm font-semibold text-muted">Selling / cost price</p>
            <p class="mt-2 font-display text-2xl font-bold">@peso($product->unit_price)</p>
            <p class="text-sm text-muted">Cost @peso($product->cost_price)</p>
        </div>
        <div class="rounded-2xl bg-ink p-5 text-white shadow-card">
            <p class="text-sm font-semibold text-white/70">Stock value (at cost)</p>
            <p class="mt-2 font-display text-2xl font-bold">@peso($product->stockValue())</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
            <h2 class="mb-4 font-display text-xl font-bold">Details</h2>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-muted">Status</dt><dd><x-ui.badge :tone="$product->status->tone()" dot>{{ $product->status->label() }}</x-ui.badge></dd></div>
                <div><dt class="text-muted">Category</dt><dd class="font-semibold">{{ $product->category->name }}</dd></div>
                <div><dt class="text-muted">Supplier</dt>
                    <dd class="font-semibold">
                        @if ($product->supplier)
                            <a href="{{ route('suppliers.show', $product->supplier) }}" class="hover:underline">{{ $product->supplier->name }}</a>
                        @else — @endif
                    </dd></div>
                <div><dt class="text-muted">Description</dt><dd>{{ $product->description ?: '—' }}</dd></div>
                <div><dt class="text-muted">Added</dt><dd>{{ $product->created_at->format('M j, Y') }}</dd></div>
                <div><dt class="text-muted">Last updated</dt><dd>{{ $product->updated_at->format('M j, Y g:i A') }}</dd></div>
            </dl>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <div class="mb-3 flex items-end justify-between">
                    <h2 class="font-display text-xl font-bold">Recent transactions</h2>
                    <a href="{{ route('stock.index', ['product_id' => $product->id]) }}" class="text-sm font-semibold text-brand-700 hover:underline">Full history</a>
                </div>
                @forelse ($transactions as $t)
                    <a href="{{ route('stock.show', $t) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div>
                            <p class="text-sm font-semibold">{{ $t->reference_no }}</p>
                            <p class="text-xs text-muted">{{ $t->transacted_at->format('M j, Y g:i A') }} · {{ $t->user?->name ?? 'System' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-ui.badge :tone="$t->type->tone()">{{ $t->type->label() }}</x-ui.badge>
                            <span class="w-14 text-right font-semibold tabular-nums">{{ $t->type->value === 'in' ? '+' : '−' }}{{ number_format($t->quantity) }}</span>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-muted">No stock movements recorded yet.</p>
                @endforelse
            </section>

            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-3 font-display text-xl font-bold">On purchase orders</h2>
                @forelse ($orderItems as $item)
                    <a href="{{ route('purchase-orders.show', $item->purchaseOrder) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div>
                            <p class="text-sm font-semibold">{{ $item->purchaseOrder->po_number }}</p>
                            <p class="text-xs text-muted">{{ $item->purchaseOrder->supplier->name }} · {{ $item->quantity_received }}/{{ $item->quantity_ordered }} received</p>
                        </div>
                        <x-ui.badge :tone="$item->purchaseOrder->status->tone()" dot>{{ $item->purchaseOrder->status->label() }}</x-ui.badge>
                    </a>
                @empty
                    <p class="text-sm text-muted">This product is not on any purchase order.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
