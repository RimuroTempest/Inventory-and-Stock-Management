<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function __construct(protected StockService $stock)
    {
    }

    public function create(array $data, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $user) {
            $order = PurchaseOrder::create([
                'po_number' => $this->makeNumber(),
                'supplier_id' => $data['supplier_id'],
                'created_by' => $user->id,
                'status' => PurchaseOrderStatus::Draft,
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'total_amount' => 0,
            ]);

            $this->syncItems($order, $data['items']);

            return $order;
        });
    }

    public function update(PurchaseOrder $order, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $data) {
            $order = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($order, [PurchaseOrderStatus::Draft], 'Only draft orders can be edited.');

            $order->update([
                'supplier_id' => $data['supplier_id'],
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($order, $data['items']);

            return $order;
        });
    }

    public function submit(PurchaseOrder $order): void
    {
        $this->transition($order, [PurchaseOrderStatus::Draft], fn (PurchaseOrder $o) => $o->update([
            'status' => PurchaseOrderStatus::Pending,
        ]), 'Only draft orders can be submitted.');
    }

    public function approve(PurchaseOrder $order, User $user): void
    {
        $this->transition($order, [PurchaseOrderStatus::Pending], fn (PurchaseOrder $o) => $o->update([
            'status' => PurchaseOrderStatus::Approved,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]), 'Only pending orders can be approved.');
    }

    public function cancel(PurchaseOrder $order): void
    {
        $this->transition(
            $order,
            [PurchaseOrderStatus::Draft, PurchaseOrderStatus::Pending, PurchaseOrderStatus::Approved],
            function (PurchaseOrder $o) {
                if ($o->items()->where('quantity_received', '>', 0)->exists()) {
                    throw ValidationException::withMessages(['general' => 'An order with received items cannot be cancelled.']);
                }
                $o->update(['status' => PurchaseOrderStatus::Cancelled]);
            },
            'This order can no longer be cancelled.'
        );
    }

    /**
     * Receive items. $quantities is [purchase_order_item_id => quantity received now].
     * Quantities can never exceed what is still outstanding, so an order can't be received twice.
     */
    public function receive(PurchaseOrder $order, array $quantities, User $user): void
    {
        DB::transaction(function () use ($order, $quantities, $user) {
            $order = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($order, [PurchaseOrderStatus::Approved, PurchaseOrderStatus::PartiallyReceived], 'This order is not open for receiving.');

            $items = $order->items()->lockForUpdate()->get()->keyBy('id');
            $received = 0;

            foreach ($quantities as $itemId => $qty) {
                $qty = (int) $qty;
                if ($qty === 0) {
                    continue;
                }

                $item = $items->get((int) $itemId);
                if (! $item) {
                    throw ValidationException::withMessages(['general' => 'Unknown order line.']);
                }
                if ($qty < 0 || $qty > $item->remaining()) {
                    throw ValidationException::withMessages([
                        "received.{$itemId}" => "Only {$item->remaining()} unit(s) are still outstanding for this line.",
                    ]);
                }

                $this->stock->stockIn($item->product_id, $qty, $user->id, [
                    'source' => 'purchase_order',
                    'purchase_order_id' => $order->id,
                    'unit_cost' => $item->unit_cost,
                    'remarks' => "Received against {$order->po_number}",
                ]);

                $item->quantity_received += $qty;
                $item->save();

                // Latest purchase cost becomes the product's cost (used for valuation).
                Product::whereKey($item->product_id)->update(['cost_price' => $item->unit_cost]);

                $received += $qty;
            }

            if ($received === 0) {
                throw ValidationException::withMessages(['general' => 'Enter a quantity for at least one item.']);
            }

            $complete = $items->every(fn ($i) => $i->quantity_received >= $i->quantity_ordered);
            $order->update([
                'status' => $complete ? PurchaseOrderStatus::Completed : PurchaseOrderStatus::PartiallyReceived,
            ]);
        });
    }

    public function delete(PurchaseOrder $order): void
    {
        $this->assertStatus($order, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::Cancelled], 'Only draft or cancelled orders can be deleted.');
        $order->delete();
    }

    protected function syncItems(PurchaseOrder $order, array $items): void
    {
        $order->items()->delete();

        $total = 0;
        foreach ($items as $item) {
            $order->items()->create([
                'product_id' => $item['product_id'],
                'quantity_ordered' => (int) $item['quantity'],
                'quantity_received' => 0,
                'unit_cost' => $item['unit_cost'],
            ]);
            $total += (int) $item['quantity'] * (float) $item['unit_cost'];
        }

        $order->update(['total_amount' => round($total, 2)]);
    }

    protected function transition(PurchaseOrder $order, array $allowed, callable $apply, string $message): void
    {
        DB::transaction(function () use ($order, $allowed, $apply, $message) {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($locked, $allowed, $message);
            $apply($locked);
        });
    }

    protected function assertStatus(PurchaseOrder $order, array $allowed, string $message): void
    {
        if (! in_array($order->status, $allowed, true)) {
            throw ValidationException::withMessages(['general' => $message]);
        }
    }

    protected function makeNumber(): string
    {
        do {
            $number = 'PO-'.now()->format('ymd').'-'.strtoupper(Str::random(4));
        } while (PurchaseOrder::where('po_number', $number)->exists());

        return $number;
    }
}
