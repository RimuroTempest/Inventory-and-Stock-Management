@extends('layouts.app')

@section('title', 'Purchase orders')
@section('subtitle', 'Orders placed with suppliers and their delivery progress')

@section('actions')
    <x-ui.button href="{{ route('purchase-orders.create') }}"><x-heroicon-o-plus class="size-4" /> New purchase order</x-ui.button>
@endsection

@section('content')
    <x-ui.search placeholder="Search PO number or supplier" class="mb-5">
        <x-ui.select name="status">
            <option value="">All statuses</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.search>

    @if ($purchaseOrders->isEmpty())
        <x-ui.empty-state icon="heroicon-o-clipboard-document-list" title="No purchase orders found"
                          description="Create an order to restock from a supplier.">
            <x-ui.button href="{{ route('purchase-orders.create') }}">New purchase order</x-ui.button>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <tr><th>Order</th><th>Supplier</th><th>Date</th><th>Status</th><th>Received</th><th class="text-right">Total</th></tr>
            </x-slot:head>
            @foreach ($purchaseOrders as $o)
                @php $pct = $o->receivedPercent(); @endphp
                <tr>
                    <td><a href="{{ route('purchase-orders.show', $o) }}" class="font-semibold hover:underline">{{ $o->po_number }}</a>
                        <p class="text-xs text-muted">{{ $o->items->count() }} {{ \Illuminate\Support\Str::plural('line', $o->items->count()) }}</p></td>
                    <td>{{ $o->supplier->name }}</td>
                    <td class="whitespace-nowrap">{{ $o->order_date->format('M j, Y') }}</td>
                    <td><x-ui.badge :tone="$o->status->tone()" dot>{{ $o->status->label() }}</x-ui.badge></td>
                    <td class="min-w-32">
                        <div class="h-2 overflow-hidden rounded-full bg-ink/10"><div class="h-full rounded-full bg-mint-500" style="width: {{ $pct }}%"></div></div>
                        <p class="mt-1 text-xs text-muted">{{ $pct }}%</p>
                    </td>
                    <td class="text-right font-semibold tabular-nums">@peso($o->total_amount)</td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :paginator="$purchaseOrders" />
    @endif
@endsection
