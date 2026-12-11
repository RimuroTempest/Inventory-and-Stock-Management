<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    /** Report catalogue. Flags say which filters each report supports. */
    public const TYPES = [
        'inventory' => [
            'title' => 'Current Inventory', 'icon' => 'heroicon-o-cube', 'tone' => 'brand',
            'description' => 'Quantity on hand and value for every product.',
            'dates' => false, 'product' => true, 'category' => true,
        ],
        'low-stock' => [
            'title' => 'Low-Stock Products', 'icon' => 'heroicon-o-exclamation-triangle', 'tone' => 'danger',
            'description' => 'Active products at or below their reorder level.',
            'dates' => false, 'product' => true, 'category' => true,
        ],
        'stock-in' => [
            'title' => 'Stock-In History', 'icon' => 'heroicon-o-arrow-down-tray', 'tone' => 'mint',
            'description' => 'Every receipt of stock in a date range.',
            'dates' => true, 'product' => true, 'category' => true,
        ],
        'stock-out' => [
            'title' => 'Stock-Out History', 'icon' => 'heroicon-o-arrow-up-tray', 'tone' => 'sun',
            'description' => 'Every issue of stock in a date range.',
            'dates' => true, 'product' => true, 'category' => true,
        ],
        'valuation' => [
            'title' => 'Inventory Valuation', 'icon' => 'heroicon-o-banknotes', 'tone' => 'info',
            'description' => 'Value at cost and at selling price, by category.',
            'dates' => false, 'product' => true, 'category' => true,
        ],
        'purchase-orders' => [
            'title' => 'Purchase Order History', 'icon' => 'heroicon-o-clipboard-document-list', 'tone' => 'brand',
            'description' => 'Purchase orders in a date range with their status.',
            'dates' => true, 'product' => true, 'category' => true,
        ],
    ];

    /**
     * @param  array{from?:?string,to?:?string,product_id?:?string,category_id?:?string,q?:?string}  $f
     * @return array{title:string, description:string, columns:array, rows:array, summary:array, totals:?array}
     */
    public function build(string $type, array $f): array
    {
        $data = match ($type) {
            'inventory' => $this->inventory($f),
            'low-stock' => $this->lowStock($f),
            'stock-in' => $this->movements($f, 'in'),
            'stock-out' => $this->movements($f, 'out'),
            'valuation' => $this->valuation($f),
            'purchase-orders' => $this->purchaseOrders($f),
        };

        return $data + [
            'title' => self::TYPES[$type]['title'],
            'description' => self::TYPES[$type]['description'],
            'totals' => null,
        ];
    }

    protected function productQuery(array $f): Builder
    {
        return Product::query()->with(['category', 'supplier'])
            ->when(! empty($f['category_id']), fn ($q) => $q->where('category_id', $f['category_id']))
            ->when(! empty($f['product_id']), fn ($q) => $q->whereKey($f['product_id']))
            ->when(! empty($f['q']), fn ($q) => $q->search($f['q']));
    }

    protected function inventory(array $f): array
    {
        $products = $this->productQuery($f)->orderBy('name')->get();

        $rows = $products->map(fn (Product $p) => [
            'sku' => $p->sku,
            'name' => $p->name,
            'category' => $p->category->name,
            'supplier' => $p->supplier?->name ?? '—',
            'quantity' => $p->quantity,
            'reorder' => $p->reorder_level,
            'cost' => (float) $p->cost_price,
            'value' => $p->stockValue(),
            'status' => $p->stockLevelLabel(),
        ])->all();

        return [
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU'],
                ['key' => 'name', 'label' => 'Product'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'supplier', 'label' => 'Supplier'],
                ['key' => 'quantity', 'label' => 'Qty', 'type' => 'int'],
                ['key' => 'reorder', 'label' => 'Reorder at', 'type' => 'int'],
                ['key' => 'cost', 'label' => 'Unit cost', 'type' => 'money'],
                ['key' => 'value', 'label' => 'Value', 'type' => 'money'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Products', 'value' => count($rows), 'type' => 'int'],
                ['label' => 'Units on hand', 'value' => $products->sum('quantity'), 'type' => 'int'],
                ['label' => 'Inventory value', 'value' => $products->sum(fn ($p) => $p->stockValue()), 'type' => 'money'],
            ],
        ];
    }

    protected function lowStock(array $f): array
    {
        $products = $this->productQuery($f)->active()->lowStock()->orderBy('quantity')->orderBy('name')->get();

        $rows = $products->map(fn (Product $p) => [
            'sku' => $p->sku,
            'name' => $p->name,
            'category' => $p->category->name,
            'supplier' => $p->supplier?->name ?? '—',
            'quantity' => $p->quantity,
            'reorder' => $p->reorder_level,
            'shortfall' => max(0, $p->reorder_level - $p->quantity),
            'status' => $p->stockLevelLabel(),
        ])->all();

        return [
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU'],
                ['key' => 'name', 'label' => 'Product'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'supplier', 'label' => 'Supplier'],
                ['key' => 'quantity', 'label' => 'Qty', 'type' => 'int'],
                ['key' => 'reorder', 'label' => 'Reorder at', 'type' => 'int'],
                ['key' => 'shortfall', 'label' => 'Shortfall', 'type' => 'int'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Low-stock products', 'value' => count($rows), 'type' => 'int'],
                ['label' => 'Critical', 'value' => $products->filter(fn ($p) => $p->stockLevel() === 'critical')->count(), 'type' => 'int'],
                ['label' => 'Out of stock', 'value' => $products->filter(fn ($p) => $p->stockLevel() === 'out')->count(), 'type' => 'int'],
            ],
        ];
    }

    protected function movements(array $f, string $type): array
    {
        $transactions = StockTransaction::query()
            ->with(['product.category', 'user'])
            ->where('type', $type)
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('transacted_at', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('transacted_at', '<=', $f['to']))
            ->when(! empty($f['product_id']), fn ($q) => $q->where('product_id', $f['product_id']))
            ->when(! empty($f['category_id']), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('category_id', $f['category_id'])))
            ->when(! empty($f['q']), fn ($q) => $q->where(function ($w) use ($f) {
                $w->where('reference_no', 'like', "%{$f['q']}%")
                    ->orWhere('external_ref', 'like', "%{$f['q']}%")
                    ->orWhereHas('product', fn ($p) => $p->search($f['q']));
            }))
            ->orderByDesc('transacted_at')->orderByDesc('id')
            ->get();

        $rows = $transactions->map(fn (StockTransaction $t) => [
            'date' => $t->transacted_at->format('Y-m-d H:i'),
            'reference' => $t->reference_no,
            'product' => $t->product->name,
            'category' => $t->product->category->name,
            'quantity' => $t->quantity,
            'unit_cost' => $t->unit_cost !== null ? (float) $t->unit_cost : null,
            'total' => $t->unit_cost !== null ? $t->quantity * (float) $t->unit_cost : null,
            'source' => ucwords(str_replace('_', ' ', $t->source)),
            'user' => $t->user?->name ?? '—',
            'remarks' => $t->remarks ?? '',
        ])->all();

        return [
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'reference', 'label' => 'Reference'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'quantity', 'label' => 'Qty', 'type' => 'int'],
                ['key' => 'unit_cost', 'label' => 'Unit cost', 'type' => 'money'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
                ['key' => 'source', 'label' => 'Source'],
                ['key' => 'user', 'label' => 'By'],
                ['key' => 'remarks', 'label' => 'Remarks'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Transactions', 'value' => count($rows), 'type' => 'int'],
                ['label' => 'Units', 'value' => $transactions->sum('quantity'), 'type' => 'int'],
                ['label' => 'Recorded value', 'value' => array_sum(array_column($rows, 'total')), 'type' => 'money'],
            ],
        ];
    }

    protected function valuation(array $f): array
    {
        $products = $this->productQuery($f)->get()->groupBy('category_id');

        $rows = [];
        foreach ($products as $group) {
            $cost = $group->sum(fn ($p) => $p->stockValue());
            $retail = $group->sum(fn ($p) => $p->quantity * (float) $p->unit_price);
            $rows[] = [
                'category' => $group->first()->category->name,
                'products' => $group->count(),
                'units' => $group->sum('quantity'),
                'cost_value' => $cost,
                'retail_value' => $retail,
                'margin' => $retail - $cost,
            ];
        }
        usort($rows, fn ($a, $b) => strcmp($a['category'], $b['category']));

        $totals = [
            'category' => 'Total',
            'products' => array_sum(array_column($rows, 'products')),
            'units' => array_sum(array_column($rows, 'units')),
            'cost_value' => array_sum(array_column($rows, 'cost_value')),
            'retail_value' => array_sum(array_column($rows, 'retail_value')),
            'margin' => array_sum(array_column($rows, 'margin')),
        ];

        return [
            'columns' => [
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'products', 'label' => 'Products', 'type' => 'int'],
                ['key' => 'units', 'label' => 'Units', 'type' => 'int'],
                ['key' => 'cost_value', 'label' => 'Value at cost', 'type' => 'money'],
                ['key' => 'retail_value', 'label' => 'Value at selling price', 'type' => 'money'],
                ['key' => 'margin', 'label' => 'Potential margin', 'type' => 'money'],
            ],
            'rows' => $rows,
            'totals' => $totals,
            'summary' => [
                ['label' => 'Value at cost', 'value' => $totals['cost_value'], 'type' => 'money'],
                ['label' => 'Value at selling price', 'value' => $totals['retail_value'], 'type' => 'money'],
                ['label' => 'Potential margin', 'value' => $totals['margin'], 'type' => 'money'],
            ],
        ];
    }

    protected function purchaseOrders(array $f): array
    {
        $orders = PurchaseOrder::query()
            ->with(['supplier', 'items'])
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('order_date', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('order_date', '<=', $f['to']))
            ->when(! empty($f['product_id']), fn ($q) => $q->whereHas('items', fn ($i) => $i->where('product_id', $f['product_id'])))
            ->when(! empty($f['category_id']), fn ($q) => $q->whereHas('items.product', fn ($p) => $p->where('category_id', $f['category_id'])))
            ->when(! empty($f['q']), fn ($q) => $q->where(function ($w) use ($f) {
                $w->where('po_number', 'like', "%{$f['q']}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$f['q']}%"));
            }))
            ->orderByDesc('order_date')->orderByDesc('id')
            ->get();

        $rows = $orders->map(fn (PurchaseOrder $o) => [
            'po_number' => $o->po_number,
            'supplier' => $o->supplier->name,
            'order_date' => $o->order_date->format('Y-m-d'),
            'expected' => $o->expected_date?->format('Y-m-d') ?? '—',
            'status' => $o->status->label(),
            'items' => $o->items->count(),
            'received' => $o->receivedPercent().'%',
            'total' => (float) $o->total_amount,
        ])->all();

        $counted = $orders->reject(fn ($o) => $o->status->value === 'cancelled');

        return [
            'columns' => [
                ['key' => 'po_number', 'label' => 'PO number'],
                ['key' => 'supplier', 'label' => 'Supplier'],
                ['key' => 'order_date', 'label' => 'Order date'],
                ['key' => 'expected', 'label' => 'Expected'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'items', 'label' => 'Lines', 'type' => 'int'],
                ['key' => 'received', 'label' => 'Received'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Orders', 'value' => count($rows), 'type' => 'int'],
                ['label' => 'Value (excl. cancelled)', 'value' => $counted->sum(fn ($o) => (float) $o->total_amount), 'type' => 'money'],
                ['label' => 'Open orders', 'value' => $orders->filter(fn ($o) => in_array($o->status->value, ['pending', 'approved', 'partially_received'], true))->count(), 'type' => 'int'],
            ],
        ];
    }
}
