<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Support\Collection;

class DashboardService
{
    public function stats(): array
    {
        $lowStock = Product::active()->lowStock()->count();
        $critical = Product::active()->critical()->count();
        $pending = PurchaseOrder::whereIn('status', PurchaseOrderStatus::openValues())->count();
        $awaitingApproval = PurchaseOrder::where('status', PurchaseOrderStatus::Pending->value)->count();

        $stockValue = (float) Product::query()
            ->selectRaw('COALESCE(SUM(quantity * cost_price), 0) as total')
            ->value('total');

        return [
            ['label' => 'Total Products', 'icon' => 'heroicon-o-cube', 'tone' => 'brand',
                'value' => number_format(Product::count()), 'hint' => Product::active()->count().' active'],
            ['label' => 'Total Categories', 'icon' => 'heroicon-o-squares-2x2', 'tone' => 'info',
                'value' => number_format(Category::count()), 'hint' => null],
            ['label' => 'Total Suppliers', 'icon' => 'heroicon-o-truck', 'tone' => 'mint',
                'value' => number_format(Supplier::count()), 'hint' => Supplier::where('status', 'active')->count().' active'],
            ['label' => 'Total Stock Value', 'icon' => 'heroicon-o-banknotes', 'tone' => 'ink',
                'value' => '₱'.number_format($stockValue, 2), 'hint' => 'At cost price'],
            ['label' => 'Low-Stock Products', 'icon' => 'heroicon-o-exclamation-triangle', 'tone' => 'danger',
                'value' => number_format($lowStock), 'hint' => $critical.' critical'],
            ['label' => 'Pending Purchase Orders', 'icon' => 'heroicon-o-clipboard-document-list', 'tone' => 'sun',
                'value' => number_format($pending), 'hint' => $awaitingApproval.' awaiting approval'],
        ];
    }

    /** Daily stock-in / stock-out units and running net change for the last $days days. */
    public function movementChart(int $days = 30): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = StockTransaction::query()
            ->where('transacted_at', '>=', $start)
            ->selectRaw('DATE(transacted_at) as day, type, SUM(quantity) as units')
            ->groupBy('day', 'type')
            ->get();

        $in = [];
        $out = [];
        foreach ($rows as $row) {
            $type = $row->type instanceof \BackedEnum ? $row->type->value : $row->type;
            if ($type === 'in') {
                $in[$row->day] = (int) $row->units;
            } else {
                $out[$row->day] = (int) $row->units;
            }
        }

        $labels = [];
        $inData = [];
        $outData = [];
        $netData = [];
        $net = 0;

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->toDateString();
            $labels[] = $date->format('M j');
            $inData[] = $in[$key] ?? 0;
            $outData[] = $out[$key] ?? 0;
            $net += ($in[$key] ?? 0) - ($out[$key] ?? 0);
            $netData[] = $net;
        }

        return [
            'labels' => $labels,
            'in' => $inData,
            'out' => $outData,
            'net' => $netData,
            'has_data' => array_sum($inData) + array_sum($outData) > 0,
        ];
    }

    public function categoryChart(): array
    {
        $categories = Category::withCount('products')->orderByDesc('products_count')->get()
            ->filter(fn ($c) => $c->products_count > 0)->values();

        return [
            'labels' => $categories->pluck('name')->all(),
            'data' => $categories->pluck('products_count')->all(),
            'colors' => $categories->pluck('color')->all(),
            'has_data' => $categories->isNotEmpty(),
        ];
    }

    public function recentTransactions(int $limit = 8): Collection
    {
        return StockTransaction::with(['product', 'user'])
            ->latest('transacted_at')->latest('id')->limit($limit)->get();
    }

    public function lowStockProducts(int $limit = 6): Collection
    {
        return Product::with('category')->active()->lowStock()
            ->orderByRaw('quantity / GREATEST(reorder_level, 1)')
            ->orderBy('quantity')->limit($limit)->get();
    }

    /** Number shown on the sidebar bell: low-stock products + orders awaiting approval. */
    public function alertCount(): int
    {
        return Product::active()->lowStock()->count()
            + PurchaseOrder::where('status', PurchaseOrderStatus::Pending->value)->count();
    }
}
