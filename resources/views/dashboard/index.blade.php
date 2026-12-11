@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Your inventory at a glance')

@section('actions')
    <x-ui.button href="{{ route('stock.create', ['type' => 'in']) }}" variant="mint"><x-heroicon-o-arrow-down-tray class="size-4" /> Stock in</x-ui.button>
    <x-ui.button href="{{ route('stock.create', ['type' => 'out']) }}"><x-heroicon-o-arrow-up-tray class="size-4" /> Stock out</x-ui.button>
@endsection

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :tone="$stat['tone']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-5">
        <section class="rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-3">
            <h2 class="font-display text-xl font-bold">Stock movement</h2>
            <p class="mb-4 text-sm text-muted">Units in and out per day, last 30 days, with running net change</p>
            @if ($movement['has_data'])
                <div class="h-72"><canvas id="movementChart" aria-label="Stock movement chart" role="img"></canvas></div>
            @else
                <x-ui.empty-state icon="heroicon-o-chart-bar" title="No movement yet"
                                  description="Record a stock-in or stock-out and it will appear here." class="border-0 py-8" />
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-2">
            <h2 class="font-display text-xl font-bold">Category distribution</h2>
            <p class="mb-4 text-sm text-muted">Products per category</p>
            @if ($categoryChart['has_data'])
                <div class="h-72"><canvas id="categoryChart" aria-label="Category distribution chart" role="img"></canvas></div>
            @else
                <x-ui.empty-state icon="heroicon-o-squares-2x2" title="No products yet"
                                  description="Add categories and products to see the breakdown." class="border-0 py-8" />
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-3">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <h2 class="font-display text-xl font-bold">Recent activity</h2>
                    <p class="text-sm text-muted">Latest inventory transactions</p>
                </div>
                <a href="{{ route('stock.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
            </div>
            @forelse ($recent as $t)
                <a href="{{ route('stock.show', $t) }}" class="flex items-center gap-3 border-t border-line py-3 first:border-t-0">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $t->type->value === 'in' ? 'bg-mint-50 text-mint-700' : 'bg-brand-50 text-brand-700' }}">
                        @if ($t->type->value === 'in') <x-heroicon-o-arrow-down-tray class="size-5" /> @else <x-heroicon-o-arrow-up-tray class="size-5" /> @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $t->product->name }}</p>
                        <p class="truncate text-xs text-muted">{{ $t->reference_no }} · {{ $t->user?->name ?? 'System' }} · {{ $t->transacted_at->diffForHumans() }}</p>
                    </div>
                    <p class="font-display text-lg font-bold tabular-nums {{ $t->type->value === 'in' ? 'text-mint-700' : 'text-brand-700' }}">
                        {{ $t->type->value === 'in' ? '+' : '−' }}{{ number_format($t->quantity) }}
                    </p>
                </a>
            @empty
                <x-ui.empty-state icon="heroicon-o-arrows-right-left" title="No transactions yet"
                                  description="Stock-in and stock-out entries will be listed here." class="border-0 py-8" />
            @endforelse
        </section>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-2">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <h2 class="font-display text-xl font-bold">Low-stock alerts</h2>
                    <p class="text-sm text-muted">At or below the reorder level</p>
                </div>
                <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">All alerts</a>
            </div>
            @forelse ($lowStock as $p)
                <a href="{{ route('products.show', $p) }}" class="flex items-center gap-3 border-t border-line py-3 first:border-t-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $p->name }}</p>
                        <p class="text-xs text-muted">{{ $p->sku }} · reorder at {{ $p->reorder_level }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-display text-lg font-bold tabular-nums">{{ $p->quantity }}</p>
                        <x-ui.stock-badge :product="$p" />
                    </div>
                </a>
            @empty
                <x-ui.empty-state icon="heroicon-o-check-circle" title="Nothing to restock"
                                  description="Products that need attention will appear here." class="border-0 py-8" />
            @endforelse
        </section>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const move = document.getElementById('movementChart');
    if (move) {
        const d = @json($movement);
        new Chart(move, {
            data: {
                labels: d.labels,
                datasets: [
                    { type: 'bar', label: 'Stock in', data: d.in, backgroundColor: '#2FA89F', borderRadius: 2, order: 2 },
                    { type: 'bar', label: 'Stock out', data: d.out, backgroundColor: '#F5B700', borderRadius: 2, order: 2 },
                    { type: 'line', label: 'Net change', data: d.net, borderColor: '#14171A', backgroundColor: '#14171A', borderWidth: 2, pointRadius: 0, tension: 0.3, order: 1 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } }, y: { beginAtZero: true, grid: { color: '#E5E5E7' } } },
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
            },
        });
    }

    const cat = document.getElementById('categoryChart');
    if (cat) {
        const c = @json($categoryChart);
        new Chart(cat, {
            type: 'doughnut',
            data: { labels: c.labels, datasets: [{ data: c.data, backgroundColor: c.colors, borderWidth: 2, borderColor: '#fff' }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '62%',
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
            },
        });
    }
});
</script>
@endpush
