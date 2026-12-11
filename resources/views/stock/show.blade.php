@extends('layouts.app')

@section('title', $transaction->reference_no)
@section('subtitle', $transaction->type->label().' · '.$transaction->transacted_at->format('M j, Y g:i A'))
@section('back', route('stock.index'))
@section('back_label', 'Transactions')

@section('content')
    <div class="grid max-w-4xl gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-2">
            <div class="mb-5 flex items-center justify-between">
                <h2 class="font-display text-xl font-bold">Transaction details</h2>
                <x-ui.badge :tone="$transaction->type->tone()" dot>{{ $transaction->type->label() }}</x-ui.badge>
            </div>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Product</dt><dd class="font-semibold"><a href="{{ route('products.show', $transaction->product) }}" class="hover:underline">{{ $transaction->product->name }}</a><span class="block text-xs font-normal text-muted">{{ $transaction->product->sku }} · {{ $transaction->product->category->name }}</span></dd></div>
                <div><dt class="text-muted">Recorded by</dt><dd class="font-semibold">{{ $transaction->user?->name ?? '—' }}</dd></div>
                <div><dt class="text-muted">Source</dt><dd class="font-semibold">{{ ucwords(str_replace('_', ' ', $transaction->source)) }}
                    @if ($transaction->purchaseOrder) · <a class="underline" href="{{ route('purchase-orders.show', $transaction->purchaseOrder) }}">{{ $transaction->purchaseOrder->po_number }}</a> @endif</dd></div>
                <div><dt class="text-muted">External reference</dt><dd class="font-semibold">{{ $transaction->external_ref ?: '—' }}</dd></div>
                <div><dt class="text-muted">Unit cost</dt><dd class="font-semibold">{{ $transaction->unit_cost !== null ? '₱'.number_format((float) $transaction->unit_cost, 2) : '—' }}</dd></div>
                <div><dt class="text-muted">Entered into system</dt><dd class="font-semibold">{{ $transaction->created_at->format('M j, Y g:i A') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-muted">Remarks</dt><dd>{{ $transaction->remarks ?: '—' }}</dd></div>
            </dl>
        </section>

        <aside class="h-fit rounded-2xl p-6 shadow-card {{ $transaction->type->value === 'in' ? 'bg-mint-50' : 'bg-brand-50' }}">
            <p class="text-sm font-semibold text-ink/70">Quantity</p>
            <p class="font-display text-5xl font-bold tabular-nums">{{ $transaction->type->value === 'in' ? '+' : '−' }}{{ number_format($transaction->quantity) }}</p>
            <hr class="my-4 border-ink/10">
            <p class="text-sm text-ink/70">Stock level</p>
            <p class="font-display text-2xl font-bold tabular-nums">{{ number_format($transaction->quantity_before) }} → {{ number_format($transaction->quantity_after) }}</p>
            <p class="mt-4 text-xs text-ink/60">Transactions are permanent. To correct a mistake, record an opposite transaction.</p>
        </aside>
    </div>
@endsection
