@extends('layouts.app')

@php
    $lines = old('items') ?? ($order->exists
        ? $order->items->map(fn ($i) => [
            'product_id' => (string) $i->product_id, 'quantity' => $i->quantity_ordered, 'unit_cost' => (float) $i->unit_cost,
        ])->values()->all()
        : [['product_id' => '', 'quantity' => 1, 'unit_cost' => 0]]);

    $catalog = $products->mapWithKeys(fn ($p) => [$p->id => ['cost' => (float) $p->cost_price]]);
    $itemErrors = collect($errors->messages())->filter(fn ($m, $k) => str_starts_with($k, 'items'))->flatten()->unique();
@endphp

@section('title', $order->exists ? 'Edit '.$order->po_number : 'New purchase order')
@section('back', $order->exists ? route('purchase-orders.show', $order) : route('purchase-orders.index'))
@section('back_label', $order->exists ? $order->po_number : 'Purchase orders')

@section('content')
    <form method="POST" data-loading
          action="{{ $order->exists ? route('purchase-orders.update', $order) : route('purchase-orders.store') }}"
          x-data="{
              lines: @js(array_values($lines)),
              catalog: @js($catalog),
              add() { this.lines.push({ product_id: '', quantity: 1, unit_cost: 0 }) },
              remove(i) { if (this.lines.length > 1) this.lines.splice(i, 1) },
              pick(i) { const c = this.catalog[this.lines[i].product_id]; if (c) this.lines[i].unit_cost = c.cost },
              lineTotal(l) { return (Number(l.quantity) || 0) * (Number(l.unit_cost) || 0) },
              get total() { return this.lines.reduce((s, l) => s + this.lineTotal(l), 0) },
              money(v) { return '₱' + v.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
          }"
          class="space-y-6">
        @csrf
        @if ($order->exists) @method('PUT') @endif

        <section class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
            <h2 class="font-display text-xl font-bold">Order details</h2>
            <div class="grid gap-5 sm:grid-cols-3">
                <x-ui.select name="supplier_id" label="Supplier">
                    <option value="">Choose a supplier…</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected((string) old('supplier_id', $order->supplier_id) === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="order_date" type="date" label="Order date" :value="$order->order_date?->toDateString()" required />
                <x-ui.input name="expected_date" type="date" label="Expected delivery (optional)" :value="$order->expected_date?->toDateString()" />
            </div>
            <x-ui.textarea name="notes" label="Notes (optional)" :value="$order->notes" />
        </section>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-xl font-bold">Items</h2>
                <x-ui.button variant="secondary" size="sm" x-on:click="add()"><x-heroicon-o-plus class="size-4" /> Add line</x-ui.button>
            </div>

            @if ($itemErrors->isNotEmpty())
                <x-ui.alert tone="danger" class="mb-4">
                    <ul class="list-inside list-disc">@foreach ($itemErrors as $msg)<li>{{ $msg }}</li>@endforeach</ul>
                </x-ui.alert>
            @endif

            <div class="space-y-3">
                <template x-for="(line, i) in lines" :key="i">
                    <div class="grid items-end gap-3 rounded-xl border border-line p-3 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <label class="mb-1 block text-xs font-semibold text-muted" :for="'product-' + i">Product</label>
                            <select :id="'product-' + i" :name="'items[' + i + '][product_id]'" x-model="line.product_id" x-on:change="pick(i)" required
                                    class="w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
                                <option value="">Choose a product…</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-muted" :for="'qty-' + i">Quantity</label>
                            <input :id="'qty-' + i" type="number" min="1" step="1" :name="'items[' + i + '][quantity]'" x-model="line.quantity" required
                                   class="w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-muted" :for="'cost-' + i">Unit cost (₱)</label>
                            <input :id="'cost-' + i" type="number" min="0" step="0.01" :name="'items[' + i + '][unit_cost]'" x-model="line.unit_cost" required
                                   class="w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
                        </div>
                        <div class="sm:col-span-2 sm:text-right">
                            <p class="mb-1 text-xs font-semibold text-muted">Line total</p>
                            <p class="py-2.5 text-sm font-semibold tabular-nums" x-text="money(lineTotal(line))"></p>
                        </div>
                        <div class="sm:col-span-1 sm:text-right">
                            <button type="button" x-on:click="remove(i)" x-bind:disabled="lines.length === 1" aria-label="Remove line"
                                    class="grid size-10 place-items-center rounded-xl text-danger-700 hover:bg-danger-50 disabled:opacity-30 sm:ml-auto">
                                <x-heroicon-o-trash class="size-5" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-line pt-4">
                <span class="text-sm font-semibold text-muted">Order total</span>
                <span class="font-display text-3xl font-bold tabular-nums" x-text="money(total)"></span>
            </div>
        </section>

        <div class="flex gap-2">
            <x-ui.button type="submit">{{ $order->exists ? 'Save changes' : 'Save as draft' }}</x-ui.button>
            <x-ui.button href="{{ $order->exists ? route('purchase-orders.show', $order) : route('purchase-orders.index') }}" variant="secondary">Cancel</x-ui.button>
        </div>
    </form>
@endsection
