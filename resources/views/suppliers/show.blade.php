@extends('layouts.app')

@section('title', $supplier->name)
@section('subtitle', 'Supplier details')
@section('back', route('suppliers.index'))
@section('back_label', 'Suppliers')

@section('actions')
    @can('admin')
        <x-ui.button href="{{ route('suppliers.edit', $supplier) }}" variant="secondary">Edit</x-ui.button>
    @endcan
    @if ($supplier->status->value === 'active')
        <x-ui.button href="{{ route('purchase-orders.create', ['supplier' => $supplier->id]) }}"><x-heroicon-o-plus class="size-4" /> New purchase order</x-ui.button>
    @endif
@endsection

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-xl font-bold">Contact</h2>
                <x-ui.badge :tone="$supplier->status->tone()" dot>{{ $supplier->status->label() }}</x-ui.badge>
            </div>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-muted">Contact person</dt><dd class="font-semibold">{{ $supplier->contact_person ?: '—' }}</dd></div>
                <div><dt class="text-muted">Email</dt><dd class="font-semibold">{{ $supplier->email ?: '—' }}</dd></div>
                <div><dt class="text-muted">Phone</dt><dd class="font-semibold">{{ $supplier->phone ?: '—' }}</dd></div>
                <div><dt class="text-muted">Address</dt><dd class="font-semibold">{{ $supplier->address ?: '—' }}</dd></div>
            </dl>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-3 font-display text-xl font-bold">Products supplied</h2>
                @forelse ($products as $p)
                    <a href="{{ route('products.show', $p) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ $p->name }}</p>
                            <p class="text-xs text-muted">{{ $p->sku }} · {{ $p->category->name }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-semibold tabular-nums">{{ number_format($p->quantity) }}</span>
                            <x-ui.stock-badge :product="$p" />
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-muted">No products are linked to this supplier yet.</p>
                @endforelse
            </section>

            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-3 font-display text-xl font-bold">Recent purchase orders</h2>
                @forelse ($orders as $o)
                    <a href="{{ route('purchase-orders.show', $o) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div>
                            <p class="text-sm font-semibold">{{ $o->po_number }}</p>
                            <p class="text-xs text-muted">{{ $o->order_date->format('M j, Y') }} · @peso($o->total_amount)</p>
                        </div>
                        <x-ui.badge :tone="$o->status->tone()" dot>{{ $o->status->label() }}</x-ui.badge>
                    </a>
                @empty
                    <p class="text-sm text-muted">No purchase orders for this supplier yet.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
