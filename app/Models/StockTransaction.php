<?php

namespace App\Models;

use App\Enums\StockType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    protected $fillable = [
        'reference_no', 'product_id', 'user_id', 'type', 'quantity',
        'quantity_before', 'quantity_after', 'unit_cost', 'source',
        'purchase_order_id', 'external_ref', 'remarks', 'transacted_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockType::class,
            'unit_cost' => 'decimal:2',
            'transacted_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
