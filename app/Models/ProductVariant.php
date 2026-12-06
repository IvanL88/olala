<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'sku', 'transfer_price', 'list_price', 'is_active',
        'weight_grams', 'height_cm', 'width_cm', 'length_cm',
    ];

    protected function casts(): array
    {
        return [
            'transfer_price' => 'decimal:2',
            'list_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variant_attribute_value');
    }

    public function stockItem(): HasOne
    {
        return $this->hasOne(StockItem::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function label(): string
    {
        return $this->attributeValues->map->value->join(' / ');
    }

    public function transferPriceForProduct(): float
    {
        return (float) ($this->transfer_price ?? $this->product->transfer_price);
    }

    public function listPriceForProduct(): float
    {
        return (float) ($this->list_price ?? $this->product->list_price);
    }
}