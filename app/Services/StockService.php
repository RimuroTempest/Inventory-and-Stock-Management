<?php

namespace App\Services;

use App\Enums\StockType;
use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The ONLY place allowed to change products.quantity.
 * Every change is written to the stock_transactions ledger in the same DB transaction.
 */
class StockService
{
    /**
     * @param  array{source?:string, purchase_order_id?:int|null, unit_cost?:float|string|null, remarks?:string|null, external_ref?:string|null, transacted_at?:\DateTimeInterface|string|null}  $options
     */
    public function stockIn(int $productId, int $quantity, ?int $userId, array $options = []): StockTransaction
    {
        return $this->move($productId, StockType::In, $quantity, $userId, $options);
    }

    public function stockOut(int $productId, int $quantity, ?int $userId, array $options = []): StockTransaction
    {
        return $this->move($productId, StockType::Out, $quantity, $userId, $options);
    }

    protected function move(int $productId, StockType $type, int $quantity, ?int $userId, array $options): StockTransaction
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
        }

        return DB::transaction(function () use ($productId, $type, $quantity, $userId, $options) {
            // Row lock: two people moving the same product at once are processed one after the other.
            $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();

            $before = (int) $product->quantity;
            $after = $type === StockType::In ? $before + $quantity : $before - $quantity;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Not enough stock. Only {$before} unit(s) of {$product->name} are available.",
                ]);
            }

            $product->quantity = $after;
            $product->save();

            return StockTransaction::create([
                'reference_no' => $this->makeReference($type),
                'product_id' => $product->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => $quantity,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_cost' => $options['unit_cost'] ?? null,
                'source' => $options['source'] ?? 'manual',
                'purchase_order_id' => $options['purchase_order_id'] ?? null,
                'external_ref' => $options['external_ref'] ?? null,
                'remarks' => $options['remarks'] ?? null,
                'transacted_at' => $options['transacted_at'] ?? now(),
            ]);
        });
    }

    protected function makeReference(StockType $type): string
    {
        do {
            $reference = $type->prefix().'-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (StockTransaction::where('reference_no', $reference)->exists());

        return $reference;
    }
}
