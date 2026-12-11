@extends('layouts.app')

@section('title', 'Stock transactions')
@section('subtitle', 'Every movement of stock in and out, newest first')

@section('actions')
    <x-ui.button href="{{ route('stock.create', ['type' => 'in']) }}" variant="mint"><x-heroicon-o-arrow-down-tray class="size-4" /> Stock in</x-ui.button>
    <x-ui.button href="{{ route('stock.create', ['type' => 'out']) }}"><x-heroicon-o-arrow-up-tray class="size-4" /> Stock out</x-ui.button>
@endsection

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="flex items-center gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
            <span class="grid size-12 place-items-center rounded-xl bg-mint-50 text-mint-700"><x-heroicon-o-arrow-down-tray class="size-6" /></span>
            <div><p class="text-sm font-semibold text-muted">Received today</p><p class="font-display text-3xl font-bold tabular-nums">{{ number_format($todayIn) }} <span class="text-base font-semibold text-muted">units</span></p></div>
        </div>
        <div class="flex items-center gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
            <span class="grid size-12 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-heroicon-o-arrow-up-tray class="size-6" /></span>
            <div><p class="text-sm font-semibold text-muted">Issued today</p><p class="font-display text-3xl font-bold tabular-nums">{{ number_format($todayOut) }} <span class="text-base font-semibold text-muted">units</span></p></div>
        </div>
    </div>

    @if ($filteredProduct)
        <p class="mb-3 text-sm text-ink/80">Showing history for <strong>{{ $filteredProduct->name }}</strong>
            (<a class="font-semibold underline" href="{{ route('stock.index') }}">clear</a>)</p>
    @endif

    <x-ui.search placeholder="Search reference, product or SKU" class="mb-5">
        @if ($filteredProduct)<input type="hidden" name="product_id" value="{{ $filteredProduct->id }}">@endif
        <x-ui.select name="type">
            <option value="">In and out</option>
            <option value="in" @selected(request('type') === 'in')>Stock in</option>
            <option value="out" @selected(request('type') === 'out')>Stock out</option>
        </x-ui.select>
        <input type="date" name="from" value="{{ request('from') }}" aria-label="From date" class="rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
        <input type="date" name="to" value="{{ request('to') }}" aria-label="To date" class="rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
    </x-ui.search>

    @if ($transactions->isEmpty())
        <x-ui.empty-state icon="heroicon-o-arrows-right-left" title="No transactions found"
                          description="Record a stock-in or stock-out, or change your filters." />
    @else
        <x-ui.table>
            <x-slot:head>
                <tr><th>Date</th><th>Reference</th><th>Product</th><th>Type</th><th class="text-right">Qty</th><th class="text-right">Balance</th><th>By</th></tr>
            </x-slot:head>
            @foreach ($transactions as $t)
                <tr>
                    <td class="whitespace-nowrap">{{ $t->transacted_at->format('M j, Y') }}<p class="text-xs text-muted">{{ $t->transacted_at->format('g:i A') }}</p></td>
                    <td><a href="{{ route('stock.show', $t) }}" class="font-semibold hover:underline">{{ $t->reference_no }}</a></td>
                    <td>{{ $t->product->name }}<p class="text-xs text-muted">{{ $t->product->sku }}</p></td>
                    <td><x-ui.badge :tone="$t->type->tone()" dot>{{ $t->type->label() }}</x-ui.badge></td>
                    <td class="text-right font-semibold tabular-nums {{ $t->type->value === 'in' ? 'text-mint-700' : 'text-brand-700' }}">{{ $t->type->value === 'in' ? '+' : '−' }}{{ number_format($t->quantity) }}</td>
                    <td class="text-right tabular-nums text-muted">{{ number_format($t->quantity_before) }} → {{ number_format($t->quantity_after) }}</td>
                    <td>{{ $t->user?->name ?? '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :paginator="$transactions" />
    @endif
@endsection
