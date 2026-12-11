@extends('layouts.app')

@php
    $fmt = function ($value, $type) {
        if ($value === null || $value === '') return '—';
        return match ($type) {
            'money' => '₱'.number_format((float) $value, 2),
            'int' => number_format((int) $value),
            default => $value,
        };
    };
@endphp

@section('title', $report['title'])
@section('subtitle', $report['description'])
@section('back', route('reports.index'))
@section('back_label', 'Reports')

@section('actions')
    <x-ui.button variant="secondary" x-on:click="window.print()"><x-heroicon-o-printer class="size-4" /> Print</x-ui.button>
    <x-ui.button href="{{ route('reports.show', ['type' => $type] + request()->query() + ['export' => 'csv']) }}">
        <x-heroicon-o-arrow-down-tray class="size-4" /> Export CSV
    </x-ui.button>
@endsection

@section('content')
    <x-ui.search placeholder="Search" class="mb-5">
        @if ($meta['dates'])
            <input type="date" name="from" value="{{ $filters['from'] }}" aria-label="From date" class="rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
            <input type="date" name="to" value="{{ $filters['to'] }}" aria-label="To date" class="rounded-xl border border-line bg-white px-3 py-2.5 text-sm">
        @endif
        @if ($meta['category'])
            <x-ui.select name="category_id">
                <option value="">All categories</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) $filters['category_id'] === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </x-ui.select>
        @endif
        @if ($meta['product'])
            <x-ui.select name="product_id">
                <option value="">All products</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" @selected((string) $filters['product_id'] === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </x-ui.select>
        @endif
    </x-ui.search>

    {{-- Printed header --}}
    <div class="mb-4 hidden print:block">
        <p class="text-sm">{{ config('app.name') }} · generated {{ now()->format('M j, Y g:i A') }}
            @if ($meta['dates'] && $filters['from']) · {{ $filters['from'] }} to {{ $filters['to'] }} @endif</p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ($report['summary'] as $s)
            <div class="print-flat rounded-2xl border border-line bg-white p-5 shadow-card">
                <p class="text-sm font-semibold text-muted">{{ $s['label'] }}</p>
                <p class="mt-1 font-display text-3xl font-bold tabular-nums">{{ $fmt($s['value'], $s['type'] ?? null) }}</p>
            </div>
        @endforeach
    </div>

    @if (empty($report['rows']))
        <x-ui.empty-state icon="heroicon-o-document-magnifying-glass" title="No data for these filters"
                          description="Try a wider date range or clear the filters." />
    @else
        <div class="print-flat overflow-x-auto rounded-2xl border border-line bg-white shadow-card">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line bg-neutral-50 text-xs font-semibold text-muted">
                    <tr>
                        @foreach ($report['columns'] as $col)
                            <th class="px-4 py-3 {{ in_array($col['type'] ?? '', ['int', 'money'], true) ? 'text-right' : '' }}">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($report['rows'] as $row)
                        <tr>
                            @foreach ($report['columns'] as $col)
                                <td class="px-4 py-3 {{ in_array($col['type'] ?? '', ['int', 'money'], true) ? 'text-right tabular-nums' : '' }}">{{ $fmt($row[$col['key']] ?? null, $col['type'] ?? null) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                @if ($report['totals'])
                    <tfoot class="border-t-2 border-ink font-bold">
                        <tr>
                            @foreach ($report['columns'] as $col)
                                <td class="px-4 py-3 {{ in_array($col['type'] ?? '', ['int', 'money'], true) ? 'text-right tabular-nums' : '' }}">{{ $fmt($report['totals'][$col['key']] ?? null, $col['type'] ?? null) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <p class="mt-3 text-sm text-muted">{{ number_format(count($report['rows'])) }} {{ \Illuminate\Support\Str::plural('row', count($report['rows'])) }}</p>
    @endif
@endsection
