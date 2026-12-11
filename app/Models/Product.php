<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    // `quantity` is deliberately NOT fillable: it may only change through StockService.
    protected $fillable = [
        'sku', 'name', 'description', 'category_id', 'supplier_id',
        'unit_price', 'cost_price', 'reorder_level', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => RecordStatus::class,
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'quantity' => 'integer',
            'reorder_level' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', RecordStatus::Active->value);
    }

    /** At or below the reorder level. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'reorder_level');
    }

    /** At or below half of the reorder level (includes out of stock). */
    public function scopeCritical(Builder $query): Builder
    {
        return $query->whereRaw('quantity * 2 <= reorder_level');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        // Escape LIKE wildcards so searching for "50%" or "A_1" matches literally.
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like);
        });
    }

    /** out | critical | low | ok */
    public function stockLevel(): string
    {
        if ($this->quantity === 0) {
            return 'out';
        }
        if ($this->quantity * 2 <= $this->reorder_level) {
            return 'critical';
        }
        if ($this->quantity <= $this->reorder_level) {
            return 'low';
        }

        return 'ok';
    }

    public function stockLevelLabel(): string
    {
        return [
            'out' => 'Out of stock',
            'critical' => 'Critical',
            'low' => 'Low stock',
            'ok' => 'In stock',
        ][$this->stockLevel()];
    }

    public function stockValue(): float
    {
        return $this->quantity * (float) $this->cost_price;
    }
}
