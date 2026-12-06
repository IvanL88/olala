<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    protected $fillable = [
        'product_id', 'product_variant_id', 'qty_on_hand', 'qty_reserved', 'low_stock_threshold',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function available(): int
    {
        return max(0, $this->qty_on_hand - $this->qty_reserved);
    }

    public function isLowStock(): bool
    {
        return $this->available() > 0 && $this->available() <= $this->low_stock_threshold;
    }
}