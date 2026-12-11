@extends('layouts.app')

@php
    $status = $order->status;
    $steps = ['Draft', 'Pending', 'Approved', 'Receiving', 'Completed'];
    $current = $status->step();
    $pct = $order->receivedPercent();
    $isAdmin = auth()->user()->isAdmin();
@endphp

@section('title', $order->po_number)
@section('subtitle', $order->supplier->name.' · ordered '.$order->order_date->format('M j, Y'))
@section('back', route('purchase-orders.index'))
@section('back_label', 'Purchase orders')

@section('actions')
    @if ($status->value === 'draft')
        <x-ui.button href="{{ route('purchase-orders.edit', $order) }}" variant="secondary">Edit</x-ui.button>
        <form method="POST" action="{{ route('purchase-orders.submit', $order) }}" data-loading>@csrf
            <x-ui.button type="submit">Submit for approval</x-ui.button></form>
    @endif
    @if ($status->value === 'pending' && $isAdmin)
        <form method="POST" action="{{ route('purchase-orders.approve', $order) }}" data-loading>@csrf
            <x-ui.button type="submit" variant="mint"><x-heroicon-o-check class="size-4" /> Approve</x-ui.button></form>
    @endif
    @if ($isAdmin && in_array($status->value, ['draft', 'pending', 'approved'], true))
        <x-ui.button variant="secondary" class="text-danger-700" x-on:click="$dispatch('open-modal', 'cancel-order')">Cancel order</x-ui.button>
    @endif
    @if ($isAdmin && in_array($status->value, ['draft', 'cancelled'], true))
        <x-ui.button variant="ghost" class="text-danger-700" x-on:click="$dispatch('open-modal', 'delete-order')">Delete</x-ui.button>
    @endif
@endsection

@section('content')
    {{-- Progress --}}
    <section class="mb-6 rounded-2xl border border-line bg-white p-6 shadow-card">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <x-ui.badge :tone="$status->tone()" dot class="text-sm">{{ $status->label() }}</x-ui.badge>
            <p class="font-display text-3xl font-bold tabular-nums">@peso($order->total_amount)</p>
        </div>

        @if ($status->value === 'cancelled')
            <x-ui.alert tone="danger">This order was cancelled. No stock was received against it.</x-ui.alert>
        @else
            <ol class="grid grid-cols-5 gap-2">
                @foreach ($steps as $i => $label)
                    <li>
                        <div class="h-1.5 rounded-full {{ $i <= $current ? 'bg-mint-500' : 'bg-ink/10' }}"></div>
                        <p class="mt-2 text-xs font-semibold {{ $i <= $current ? 'text-ink' : 'text-muted' }}">{{ $label }}</p>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="mt-5">
            <div class="mb-1 flex justify-between text-sm"><span class="font-semibold">Items received</span><span class="tabular-nums">{{ $pct }}%</span></div>
            <div class="h-2.5 overflow-hidden rounded-full bg-ink/10"><div class="h-full rounded-full bg-mint-500" style="width: {{ $pct }}%"></div></div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($status->canReceive())
                {{-- Receiving workflow --}}
                <form method="POST" action="{{ route('purchase-orders.receive', $order) }}" data-loading
                      class="rounded-2xl border-2 border-mint-500 bg-white p-6 shadow-card">
                    @csrf
                    <h2 class="font-display text-xl font-bold">Receive items</h2>
                    <p class="mb-4 text-sm text-muted">Enter what arrived. Each entry creates a stock-in transaction. You can't receive more than is outstanding.</p>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="text-xs font-semibold text-muted"><tr><th class="pb-2">Product</th><th class="pb-2 text-right">Ordered</th><th class="pb-2 text-right">Received</th><th class="pb-2 text-right">Outstanding</th><th class="pb-2 text-right">Receive now</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td class="py-3 pr-3 font-semibold">{{ $item->product->name }}<p class="text-xs font-normal text-muted">{{ $item->product->sku }}</p></td>
                                        <td class="py-3 text-right tabular-nums">{{ $item->quantity_ordered }}</td>
                                        <td class="py-3 text-right tabular-nums">{{ $item->quantity_received }}</td>
                                        <td class="py-3 text-right font-semibold tabular-nums">{{ $item->remaining() }}</td>
                                        <td class="py-3 text-right">
                                            @if ($item->remaining() > 0)
                                                <input type="number" name="received[{{ $item->id }}]" min="0" max="{{ $item->remaining() }}" step="1"
                                                       value="{{ old('received.'.$item->id, 0) }}" aria-label="Receive now: {{ $item->product->name }}"
                                                       class="w-24 rounded-xl border {{ $errors->has('received.'.$item->id) ? 'border-danger-500' : 'border-line' }} px-3 py-2 text-right text-sm">
                                                @error('received.'.$item->id)<p class="mt-1 text-xs text-danger-700">{{ $message }}</p>@enderror
                                            @else
                                                <x-ui.badge tone="mint">Done</x-ui.badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-ui.button type="submit" variant="mint" class="mt-4"><x-heroicon-o-arrow-down-tray class="size-4" /> Receive items</x-ui.button>
                </form>
            @endif

            <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h2 class="mb-3 font-display text-xl font-bold">Order lines</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs font-semibold text-muted"><tr><th class="pb-2">Product</th><th class="pb-2 text-right">Qty</th><th class="pb-2 text-right">Unit cost</th><th class="pb-2 text-right">Received</th><th class="pb-2 text-right">Line total</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="py-3 pr-3"><a href="{{ route('products.show', $item->product) }}" class="font-semibold hover:underline">{{ $item->product->name }}</a><p class="text-xs text-muted">{{ $item->product->sku }}</p></td>
                                    <td class="py-3 text-right tabular-nums">{{ number_format($item->quantity_ordered) }}</td>
                                    <td class="py-3 text-right tabular-nums">@peso($item->unit_cost)</td>
                                    <td class="py-3 text-right tabular-nums">{{ number_format($item->quantity_received) }}</td>
                                    <td class="py-3 text-right font-semibold tabular-nums">@peso($item->lineTotal())</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr class="border-t-2 border-ink"><td colspan="4" class="pt-3 text-right font-semibold">Total</td><td class="pt-3 text-right font-display text-lg font-bold tabular-nums">@peso($order->total_amount)</td></tr></tfoot>
                    </table>
                </div>
            </section>

            @if ($order->transactions->isNotEmpty())
                <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
                    <h2 class="mb-3 font-display text-xl font-bold">Receiving history</h2>
                    @foreach ($order->transactions->sortByDesc('transacted_at') as $t)
                        <a href="{{ route('stock.show', $t) }}" class="flex items-center justify-between gap-3 border-t border-line py-2.5 first:border-t-0">
                            <div><p class="text-sm font-semibold">{{ $t->product->name }}</p>
                                <p class="text-xs text-muted">{{ $t->reference_no }} · {{ $t->transacted_at->format('M j, Y g:i A') }} · {{ $t->user?->name ?? 'System' }}</p></div>
                            <span class="font-semibold tabular-nums text-mint-700">+{{ number_format($t->quantity) }}</span>
                        </a>
                    @endforeach
                </section>
            @endif
        </div>

        <aside class="h-fit space-y-4 rounded-2xl border border-line bg-white p-6 shadow-card">
            <h2 class="font-display text-xl font-bold">Details</h2>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-muted">Supplier</dt><dd class="font-semibold"><a class="hover:underline" href="{{ route('suppliers.show', $order->supplier) }}">{{ $order->supplier->name }}</a></dd></div>
                <div><dt class="text-muted">Order date</dt><dd class="font-semibold">{{ $order->order_date->format('M j, Y') }}</dd></div>
                <div><dt class="text-muted">Expected delivery</dt><dd class="font-semibold">{{ $order->expected_date?->format('M j, Y') ?? '—' }}</dd></div>
                <div><dt class="text-muted">Created by</dt><dd class="font-semibold">{{ $order->creator?->name ?? '—' }}</dd></div>
                <div><dt class="text-muted">Approved by</dt><dd class="font-semibold">{{ $order->approver ? $order->approver->name.' · '.$order->approved_at->format('M j, Y') : '—' }}</dd></div>
                <div><dt class="text-muted">Notes</dt><dd>{{ $order->notes ?: '—' }}</dd></div>
            </dl>
        </aside>
    </div>

    @if ($isAdmin)
        <x-ui.confirm name="cancel-order" :action="route('purchase-orders.cancel', $order)" method="POST"
                      title="Cancel this order?" message="The order will be marked cancelled and can no longer be received." confirm="Cancel order" />
        <x-ui.confirm name="delete-order" :action="route('purchase-orders.destroy', $order)"
                      title="Delete this order?" message="Only draft or cancelled orders can be deleted. This cannot be undone." />
    @endif
@endsection
