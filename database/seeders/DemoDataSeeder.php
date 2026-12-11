<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseOrderService;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * SAMPLE DATA FOR TESTING ONLY.
 * Run manually with:  php artisan db:seed --class=DemoDataSeeder
 * Everything goes through the real services, so stock levels and the
 * transaction ledger stay consistent. Remarks are tagged "Sample data".
 */
class DemoDataSeeder extends Seeder
{
    public function run(StockService $stock, PurchaseOrderService $orders): void
    {
        // Use whichever admin already exists. (Looking up one hard-coded email used to create
        // a second, unwanted admin account whenever the real admin had a different email.)
        $admin = User::where('role', User::ROLE_ADMIN)->where('is_active', true)->orderBy('id')->first()
            ?? User::create([
                'name' => 'Group 7 Admin', 'email' => 'Admin@gmail.com', 'password' => 'group7password',
                'role' => User::ROLE_ADMIN, 'is_active' => true,
            ]);

        $categories = collect([
            ['Beverages', '#2BA7A0'],
            ['Snacks', '#E8833A'],
            ['Office Supplies', '#5B6B7A'],
            ['Electronics', '#2F7FBF'],
            ['Cleaning', '#8E6CCF'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::firstOrCreate(
            ['name' => $c[0]],
            ['slug' => Category::uniqueSlug($c[0]), 'color' => $c[1], 'description' => 'Sample category']
        )]);

        $suppliers = collect([
            ['Metro Wholesale Trading', 'Ana Reyes', 'ana@metrowholesale.test', '0917 555 0101', 'Colon St, Cebu City'],
            ['Cebu Office Depot', 'Ben Santos', 'ben@officedepot.test', '0917 555 0102', 'Mandaue City, Cebu'],
            ['TechSource Phils.', 'Carla Lim', 'carla@techsource.test', '0917 555 0103', 'IT Park, Cebu City'],
        ])->map(fn ($s) => Supplier::firstOrCreate(
            ['name' => $s[0]],
            ['contact_person' => $s[1], 'email' => $s[2], 'phone' => $s[3], 'address' => $s[4], 'status' => 'active']
        ));

        // sku, name, category, supplier idx, price, cost, opening qty, reorder
        $catalog = [
            ['BEV-001', 'Bottled Water 500ml', 'Beverages', 0, 20, 12, 240, 60],
            ['BEV-002', 'Iced Tea 1L', 'Beverages', 0, 45, 30, 80, 30],
            ['SNK-001', 'Potato Chips 60g', 'Snacks', 0, 35, 22, 120, 40],
            ['SNK-002', 'Chocolate Bar', 'Snacks', 0, 25, 15, 18, 30],
            ['OFF-001', 'A4 Bond Paper (ream)', 'Office Supplies', 1, 280, 215, 60, 20],
            ['OFF-002', 'Ballpoint Pen (box of 12)', 'Office Supplies', 1, 90, 60, 40, 15],
            ['OFF-003', 'Stapler', 'Office Supplies', 1, 150, 105, 6, 8],
            ['ELE-001', 'USB Flash Drive 32GB', 'Electronics', 2, 350, 260, 25, 10],
            ['ELE-002', 'Wireless Mouse', 'Electronics', 2, 480, 350, 9, 10],
            ['ELE-003', 'HDMI Cable 1.5m', 'Electronics', 2, 220, 140, 0, 8],
            ['CLN-001', 'Dishwashing Liquid 500ml', 'Cleaning', 0, 85, 58, 45, 15],
            ['CLN-002', 'Disinfectant Spray', 'Cleaning', 0, 130, 90, 3, 12],
        ];

        foreach ($catalog as $i => [$sku, $name, $category, $supplierIdx, $price, $cost, $qty, $reorder]) {
            $product = Product::firstOrCreate(['sku' => $sku], [
                'name' => $name,
                'description' => 'Sample product',
                'category_id' => $categories[$category]->id,
                'supplier_id' => $suppliers[$supplierIdx]->id,
                'unit_price' => $price,
                'cost_price' => $cost,
                'reorder_level' => $reorder,
                'status' => 'active',
            ]);

            if (! $product->wasRecentlyCreated) {
                continue;
            }

            // Opening stock, then sales spread over the last 3 weeks.
            // Opening = target quantity + planned sales, so the product ends at exactly $qty.
            $sales = [];
            foreach ([20, 14, 9, 4, 1] as $n => $daysAgo) {
                $sales[$daysAgo] = 3 + (($i + $n) % 5) * 2;
            }

            $stock->stockIn($product->id, $qty + array_sum($sales), $admin->id, [
                'source' => 'opening', 'unit_cost' => $cost, 'remarks' => 'Sample data: opening stock',
                'transacted_at' => now()->subDays(25),
            ]);

            foreach ($sales as $daysAgo => $out) {
                $stock->stockOut($product->id, $out, $admin->id, [
                    'remarks' => 'Sample data: sale', 'transacted_at' => now()->subDays($daysAgo),
                ]);
            }
        }

        // Sample purchase orders in different states.
        if (\App\Models\PurchaseOrder::count() === 0) {
            $pick = fn (string $sku) => Product::where('sku', $sku)->first();

            $draft = $orders->create([
                'supplier_id' => $suppliers[2]->id, 'order_date' => now()->toDateString(),
                'notes' => 'Sample data: draft order',
                'items' => [['product_id' => $pick('ELE-003')->id, 'quantity' => 20, 'unit_cost' => 140]],
            ], $admin);

            $pending = $orders->create([
                'supplier_id' => $suppliers[0]->id, 'order_date' => now()->subDay()->toDateString(),
                'notes' => 'Sample data: waiting for approval',
                'items' => [
                    ['product_id' => $pick('SNK-002')->id, 'quantity' => 60, 'unit_cost' => 15],
                    ['product_id' => $pick('CLN-002')->id, 'quantity' => 24, 'unit_cost' => 90],
                ],
            ], $admin);
            $orders->submit($pending);

            $partial = $orders->create([
                'supplier_id' => $suppliers[1]->id, 'order_date' => now()->subDays(5)->toDateString(),
                'notes' => 'Sample data: partly delivered',
                'items' => [
                    ['product_id' => $pick('OFF-003')->id, 'quantity' => 20, 'unit_cost' => 105],
                    ['product_id' => $pick('OFF-001')->id, 'quantity' => 40, 'unit_cost' => 215],
                ],
            ], $admin);
            $orders->submit($partial);
            $orders->approve($partial, $admin);
            $partial->load('items');
            $orders->receive($partial, [$partial->items->first()->id => 10], $admin);

            $done = $orders->create([
                'supplier_id' => $suppliers[2]->id, 'order_date' => now()->subDays(10)->toDateString(),
                'notes' => 'Sample data: completed order',
                'items' => [['product_id' => $pick('ELE-002')->id, 'quantity' => 10, 'unit_cost' => 350]],
            ], $admin);
            $orders->submit($done);
            $orders->approve($done, $admin);
            $done->load('items');
            $orders->receive($done, [$done->items->first()->id => 10], $admin);
        }
    }
}
