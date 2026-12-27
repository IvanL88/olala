<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'description', 'short_description', 'brand',
        'transfer_price', 'list_price', 'is_published', 'is_featured', 'is_new', 'has_variants',
        'material', 'care_instructions', 'size_chart', 'size_chart_image', 'season', 'tags', 'buyer_notes',
        'weight_grams', 'height_cm', 'width_cm', 'length_cm',
    ];

    protected function casts(): array
    {
        return [
            'transfer_price' => 'decimal:2',
            'list_price' => 'decimal:2',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'has_variants' => 'boolean',
        ];
    }

    public function sizeChartImageUrl(): ?string
    {
        return $this->size_chart_image
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->size_chart_image)
            : null;
    }

    public function extraCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function allImages(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->whereNull('product_variant_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
            ->whereNull('product_variant_id')
            ->where('is_primary', true);
    }

    public function availableQuantity(): int
    {
        $items = $this->relationLoaded('stockItems') ? $this->stockItems : $this->stockItems()->get();
        $items = $this->has_variants
            ? $items->whereNotNull('product_variant_id')
            : $items->whereNull('product_variant_id');

        return (int) $items->sum(fn (StockItem $item) => $item->available());
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    public function defaultStockItem(): HasOne
    {
        return $this->hasOne(StockItem::class)->whereNull('product_variant_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeMatchingTerm(Builder $query, string $term): Builder
    {
        if (mb_strlen($term) < 2) {
            return $query->whereRaw('1 = 0');
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $inner) use ($like) {
            $inner->where('name', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('tags', 'like', $like)
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like))
                ->orWhereHas('extraCategories', fn (Builder $category) => $category->where('name', 'like', $like))
                ->orWhereHas('variants.attributeValues', fn (Builder $value) => $value->where('value', 'like', $like));
        });
    }
}