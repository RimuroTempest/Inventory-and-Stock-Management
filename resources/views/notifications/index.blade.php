@extends('layouts.app')

@section('title', 'Notifications')
@section('subtitle', 'Live alerts based on your current stock and orders')

@section('content')
    @php $nothing = $critical->isEmpty() && $low->isEmpty() && $awaitingApproval->isEmpty() && $awaitingReceipt->isEmpty(); @endphp

    @if ($nothing)
        <x-ui.empty-state icon="heroicon-o-check-circle" title="All clear" description="No stock alerts and no orders waiting for action." class="mb-6" />
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($critical->isNotEmpty())
            <section class="rounded-2xl border-2 border-danger-500 bg-white p-6 shadow-card">
                <h2 class="mb-1 flex items-center gap-2 font-display text-xl font-bold text-danger-700"><x-heroicon-o-exclamation-circle class="size-6" /> Critical stock ({{ $critical->count() }})</h2>
                <p class="mb-3 text-sm text-muted">At or below half of the reorder level, or out of stock.</p>
                @foreach ($critical as $p)
                    <a href="{{ route('products.show', $p) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $p->name }}</p><p class="text-xs text-muted">{{ $p->sku }} · reorder at {{ $p->reorder_level }}</p></div>
                        <div class="flex items-center gap-3"><span class="font-display text-lg font-bold tabular-nums">{{ $p->quantity }}</span><x-ui.stock-badge :product="$p" /></div>
                    </a>
                @endforeach
            </section>
        @endif

        @if ($low->isNotEmpty())
            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-1 flex items-center gap-2 font-display text-xl font-bold text-sun-700"><x-heroicon-o-exclamation-triangle class="size-6" /> Low stock ({{ $low->count() }})</h2>
                <p class="mb-3 text-sm text-muted">At or below the reorder level.</p>
                @foreach ($low as $p)
                    <a href="{{ route('products.show', $p) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $p->name }}</p><p class="text-xs text-muted">{{ $p->sku }} · reorder at {{ $p->reorder_level }}</p></div>
                        <div class="flex items-center gap-3"><span class="font-display text-lg font-bold tabular-nums">{{ $p->quantity }}</span><x-ui.stock-badge :product="$p" /></div>
                    </a>
                @endforeach
            </section>
        @endif

        @if ($awaitingApproval->isNotEmpty())
            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-1 flex items-center gap-2 font-display text-xl font-bold"><x-heroicon-o-clock class="size-6 text-sun-700" /> Awaiting approval ({{ $awaitingApproval->count() }})</h2>
                @foreach ($awaitingApproval as $o)
                    <a href="{{ route('purchase-orders.show', $o) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div><p class="text-sm font-semibold">{{ $o->po_number }}</p><p class="text-xs text-muted">{{ $o->supplier->name }} · {{ $o->order_date->format('M j') }}</p></div>
                        <span class="font-semibold tabular-nums">@peso($o->total_amount)</span>
                    </a>
                @endforeach
            </section>
        @endif

        @if ($awaitingReceipt->isNotEmpty())
            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-1 flex items-center gap-2 font-display text-xl font-bold"><x-heroicon-o-truck class="size-6 text-info-700" /> Waiting for delivery ({{ $awaitingReceipt->count() }})</h2>
                @foreach ($awaitingReceipt as $o)
                    <a href="{{ route('purchase-orders.show', $o) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                        <div><p class="text-sm font-semibold">{{ $o->po_number }}</p><p class="text-xs text-muted">{{ $o->supplier->name }} · expected {{ $o->expected_date?->format('M j') ?? 'no date' }}</p></div>
                        <x-ui.badge :tone="$o->status->tone()" dot>{{ $o->status->label() }}</x-ui.badge>
                    </a>
                @endforeach
            </section>
        @endif

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-2">
            <h2 class="mb-3 font-display text-xl font-bold">Recent inventory events</h2>
            @forelse ($events as $t)
                <a href="{{ route('stock.show', $t) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                    <div><p class="text-sm font-semibold">{{ $t->type->label() }}: {{ $t->product->name }}</p>
                        <p class="text-xs text-muted">{{ $t->transacted_at->diffForHumans() }} · {{ $t->user?->name ?? 'System' }}</p></div>
                    <span class="font-semibold tabular-nums {{ $t->type->value === 'in' ? 'text-mint-700' : 'text-brand-700' }}">{{ $t->type->value === 'in' ? '+' : '−' }}{{ number_format($t->quantity) }}</span>
                </a>
            @empty
                <p class="text-sm text-muted">No inventory events yet.</p>
            @endforelse
        </section>
    </div>
@endsection
