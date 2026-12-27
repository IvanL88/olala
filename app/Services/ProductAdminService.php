<?php

namespace App\Services;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductAdminService
{
    public function __construct(
        private InventoryService $inventory,
        private ProductImageStorage $images,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, UploadedFile>  $variantImages
     */
    public function save(?Product $product, array $input, array $photos = [], array $variantImages = []): Product
    {
        $guideFiles = ['created' => null, 'obsolete' => null];

        try {
            $saved = DB::transaction(function () use ($product, $input, $photos, $variantImages, &$guideFiles) {
            $creating = $product === null;
            $payload = [
                'category_id' => $input['category_id'],
                'name' => trim((string) $input['name']),
                'sku' => $this->normalizeSku($input['sku'] ?? null),
                'short_description' => $this->blank($input['short_description'] ?? null),
                'description' => $this->blank($input['description'] ?? null),
                'brand' => $this->blank($input['brand'] ?? null),
                'transfer_price' => $input['transfer_price'],
                'list_price' => $input['list_price'],
                'is_published' => ($input['save_as'] ?? 'draft') === 'published',
                'is_featured' => (bool) ($input['is_featured'] ?? false),
                'material' => $this->blank($input['material'] ?? null),
                'care_instructions' => $this->blank($input['care_instructions'] ?? null),
                'size_chart' => $this->blank($input['size_chart'] ?? null),
                'season' => $this->blank($input['season'] ?? null),
                'tags' => $this->blank($input['tags'] ?? null),
                'buyer_notes' => $this->blank($input['buyer_notes'] ?? null),
            ];
            foreach (['weight_grams', 'height_cm', 'width_cm', 'length_cm'] as $field) {
                if (array_key_exists($field, $input)) {
                    $payload[$field] = $this->positiveInt($input[$field]);
                }
            }

            if ($payload['sku'] && $this->skuTaken($payload['sku'], $product?->id)) {
                throw ValidationException::withMessages([
                    'sku' => 'Ese SKU ya está usado.',
                ]);
            }

            if ($creating) {
                $payload['slug'] = $this->uniqueSlug($payload['name']);
                $payload['is_new'] = false;
                $payload['has_variants'] = false;
                $product = Product::query()->create($payload);
            } else {
                $product->update($payload);
            }

            $guideFiles = $this->syncSizeChartImage($product, $input);

            $this->syncExtraCategories($product, $input['extra_category_ids'] ?? []);
            $this->syncImages($product, $input, $photos);
            $this->syncVariants($product, $input['variants'] ?? [], $variantImages, $this->blank($input['stock_note'] ?? null));
            $product->update(['has_variants' => $product->variants()->exists()]);

            if (! $product->has_variants) {
                $this->syncSimpleStock($product, $input);
            }

            return $product->fresh();
            });
        } catch (\Throwable $e) {
            if ($guideFiles['created']) {
                Storage::disk('public')->delete($guideFiles['created']);
            }
            throw $e;
        }

        if ($guideFiles['obsolete']) {
            $obsolete = $guideFiles['obsolete'];
            DB::afterCommit(fn () => $this->deleteUnusedSizeChart($obsolete));
        }

        return $saved;
    }

    /** @return array{created: ?string, obsolete: ?string} */
    private function syncSizeChartImage(Product $product, array $input): array
    {
        $previous = $product->size_chart_image;
        $file = $input['size_chart_image'] ?? null;

        if ($file instanceof UploadedFile) {
            $extension = match ($file->getMimeType()) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/jpeg' => 'jpg',
                default => throw ValidationException::withMessages([
                    'size_chart_image' => 'La guía de talles tiene que ser una imagen jpg, png o webp.',
                ]),
            };
            $path = 'products/'.$product->id.'/size-chart-'.Str::uuid().'.'.$extension;
            $content = file_get_contents($file->getRealPath());
            if ($content === false || ! Storage::disk('public')->put($path, $content)) {
                Storage::disk('public')->delete($path);
                throw ValidationException::withMessages([
                    'size_chart_image' => 'No se pudo guardar la guía de talles. Intentá nuevamente.',
                ]);
            }
            $product->size_chart_image = $path;
            try {
                $product->save();
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($path);
                throw $e;
            }

            return ['created' => $path, 'obsolete' => $previous];
        }

        if ($previous && filter_var($input['delete_size_chart_image'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $product->update(['size_chart_image' => null]);

            return ['created' => null, 'obsolete' => $previous];
        }

        return ['created' => null, 'obsolete' => null];
    }

    private function deleteUnusedSizeChart(string $path): void
    {
        if (! Product::withTrashed()->where('size_chart_image', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    public function duplicate(Product $source): Product
    {
        return DB::transaction(function () use ($source) {
            $source->load('variants.attributeValues', 'variants.stockItem', 'allImages', 'extraCategories');
            $copy = $source->replicate(['slug', 'sku']);
            $copy->name = $source->name.' (copia)';
            $copy->slug = $this->uniqueSlug($copy->name);
            $copy->sku = $source->sku ? $this->uniqueSku($source->sku.'-COPIA') : null;
            $copy->is_published = false;
            $copy->is_featured = false;
            $copy->size_chart_image = null;
            $copy->save();

            if ($source->size_chart_image && Storage::disk('public')->exists($source->size_chart_image)) {
                $extension = pathinfo($source->size_chart_image, PATHINFO_EXTENSION);
                $guidePath = 'products/'.$copy->id.'/size-chart-'.Str::uuid().'.'.$extension;
                if (! Storage::disk('public')->copy($source->size_chart_image, $guidePath)) {
                    throw ValidationException::withMessages([
                        'size_chart_image' => 'No se pudo copiar la guía de talles. Intentá nuevamente.',
                    ]);
                }
                $copy->update(['size_chart_image' => $guidePath]);
            }
            $copy->extraCategories()->sync($source->extraCategories->pluck('id')->all());

            $variantMap = [];
            foreach ($source->variants as $variant) {
                $newVariant = $variant->replicate();
                $newVariant->product_id = $copy->id;
                $newVariant->sku = $this->uniqueSku($variant->sku.'-COPIA');
                $newVariant->save();
                $newVariant->attributeValues()->sync($variant->attributeValues->pluck('id')->all());
                StockItem::query()->create([
                    'product_id' => $copy->id,
                    'product_variant_id' => $newVariant->id,
                    'qty_on_hand' => 0,
                    'qty_reserved' => 0,
                    'low_stock_threshold' => $variant->stockItem?->low_stock_threshold ?? 3,
                ]);
                $variantMap[$variant->id] = $newVariant->id;
            }

            foreach ($source->allImages as $image) {
                $paths = $this->images->copy($image, $copy->id);
                ProductImage::query()->create([
                    'product_id' => $copy->id,
                    'product_variant_id' => $image->product_variant_id
                        ? ($variantMap[$image->product_variant_id] ?? null)
                        : null,
                    'path' => $paths['path'],
                    'thumb_path' => $paths['thumb_path'],
                    'alt' => $image->alt,
                    'sort_order' => $image->sort_order,
                    'is_primary' => $image->is_primary,
                ]);
            }

            if (! $copy->has_variants) {
                StockItem::query()->create([
                    'product_id' => $copy->id,
                    'product_variant_id' => null,
                    'qty_on_hand' => 0,
                    'qty_reserved' => 0,
                    'low_stock_threshold' => $source->defaultStockItem?->low_stock_threshold ?? 3,
                ]);
            }

            return $copy;
        });
    }

    /** @return list<string> */
    public function publishErrors(Product $product): array
    {
        $errors = [];
        if (trim((string) $product->name) === '') {
            $errors[] = 'Falta el nombre.';
        }
        if (! $product->category_id) {
            $errors[] = 'Falta la categoría.';
        }
        if (! $product->sku) {
            $errors[] = 'Falta el SKU para publicar.';
        }
        if ($product->images()->count() < 1) {
            $errors[] = 'Falta una foto para publicar.';
        }
        if ($product->has_variants && ! $product->variants()->where('is_active', true)->exists()) {
            $errors[] = 'Para publicar tiene que haber al menos una variante activa.';
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int, UploadedFile>  $photos
     */
    private function syncImages(Product $product, array $input, array $photos): void
    {
        $deleteIds = array_map('intval', $input['delete_images'] ?? []);
        if ($deleteIds) {
            $product->images()->whereIn('id', $deleteIds)->get()->each(function (ProductImage $image) {
                $this->images->deleteFiles($image);
                $image->delete();
            });
        }

        $pairs = [];
        foreach ($input['image_order'] ?? [] as $id => $order) {
            $pairs[] = ['id' => (int) $id, 'order' => (int) $order];
        }
        usort($pairs, fn (array $left, array $right): int => $left['order'] <=> $right['order'] ?: $left['id'] <=> $right['id']);
        $ids = array_values(array_filter(
            array_column($pairs, 'id'),
            fn (int $id) => $product->images()->where('id', $id)->exists(),
        ));
        $primaryId = (int) ($input['primary_image_id'] ?? 0);
        if ($primaryId > 0 && in_array($primaryId, $ids, true)) {
            $ids = array_values(array_filter($ids, fn (int $id) => $id !== $primaryId));
            array_unshift($ids, $primaryId);
        }
        if ($ids !== []) {
            $product->images()->update(['is_primary' => false]);
            foreach ($ids as $index => $id) {
                $product->images()->where('id', $id)->update([
                    'sort_order' => $index,
                    'is_primary' => $index === 0,
                ]);
            }
        }

        $sort = (int) $product->images()->max('sort_order');
        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        foreach ($photos as $photo) {
            $sort++;
            $stored = $this->images->store($photo, $product->id);
            $isPrimary = ! $hasPrimary;
            $hasPrimary = true;
            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $stored['path'],
                'thumb_path' => $stored['thumb_path'],
                'alt' => $product->name,
                'sort_order' => $sort,
                'is_primary' => $isPrimary,
            ]);
        }

        if (! $product->images()->where('is_primary', true)->exists()) {
            $first = $product->images()->orderBy('sort_order')->first();
            $first?->update(['is_primary' => true]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, UploadedFile>  $variantImages
     */
    private function syncVariants(Product $product, array $rows, array $variantImages, ?string $note): void
    {
        $prepared = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row) || ! $this->variantRowIsFilled($row)) {
                continue;
            }
            $ids = [$this->attributeValueId('talle', 'Talle', (string) $row['talle'])];
            if ($this->blank($row['color'] ?? null)) {
                $ids[] = $this->attributeValueId('color', 'Color', (string) $row['color']);
            }
            if ($this->blank($row['estampado'] ?? null)) {
                $ids[] = $this->attributeValueId('estampado', 'Estampado', (string) $row['estampado']);
            }
            sort($ids);
            $key = implode('-', $ids);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    "variants.$index.talle" => 'Hay dos variantes con el mismo talle, color y estampado.',
                ]);
            }
            $seen[$key] = true;
            $prepared[] = ['index' => $index, 'row' => $row, 'ids' => $ids];
        }

        $kept = [];
        foreach ($prepared as $item) {
            $index = $item['index'];
            $row = $item['row'];
            $sku = $this->normalizeSku($row['sku'] ?? null);
            $variantId = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
            if ($sku === null || $this->skuTaken($sku, $product->id, $variantId)) {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => 'Ese SKU ya está usado.',
                ]);
            }
            if ($sku === $product->sku) {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => 'El SKU de la variante tiene que ser distinto del SKU del producto.',
                ]);
            }

            $variant = $variantId
                ? ProductVariant::query()->where('product_id', $product->id)->find($variantId)
                : null;
            if ($variantId && ! $variant) {
                throw ValidationException::withMessages([
                    "variants.$index.id" => 'La variante no pertenece a este producto.',
                ]);
            }

            $attributes = [
                'sku' => $sku,
                'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'transfer_price' => $this->nullableDecimal($row['transfer_price'] ?? null),
                'list_price' => $this->nullableDecimal($row['list_price'] ?? null),
            ];
            foreach (['weight_grams', 'height_cm', 'width_cm', 'length_cm'] as $field) {
                if (array_key_exists($field, $row)) {
                    $attributes[$field] = $this->positiveInt($row[$field]);
                }
            }

            if ($variant) {
                $variant->update($attributes);
            } else {
                $variant = ProductVariant::query()->create($attributes + ['product_id' => $product->id]);
            }
            $variant->attributeValues()->sync($item['ids']);
            $this->syncVariantStock($product, $variant, $row, $note);
            if (isset($variantImages[$index])) {
                $variant->images()->get()->each(function (ProductImage $image) {
                    $this->images->deleteFiles($image);
                    $image->delete();
                });
                $stored = $this->images->store($variantImages[$index], $product->id);
                ProductImage::query()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'path' => $stored['path'],
                    'thumb_path' => $stored['thumb_path'],
                    'alt' => $product->name,
                    'sort_order' => 0,
                    'is_primary' => false,
                ]);
            }
            $kept[] = $variant->id;
        }

        $missing = $product->variants()->when($kept, fn ($query) => $query->whereNotIn('id', $kept));
        $missing->update(['is_active' => false]);
    }

    /** @param  array<string, mixed>  $row */
    private function syncVariantStock(Product $product, ProductVariant $variant, array $row, ?string $note): void
    {
        $threshold = $this->nullableInt($row['low_stock_threshold'] ?? null) ?? 3;
        $stock = $variant->stockItem;
        if (! $stock) {
            $stock = StockItem::query()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'qty_on_hand' => 0,
                'qty_reserved' => 0,
                'low_stock_threshold' => $threshold,
            ]);
            $initial = $this->nullableInt($row['initial_qty'] ?? null) ?? 0;
            if ($initial > 0) {
                $this->inventory->inbound($stock, $initial, $note ?: 'Stock inicial');
            }

            return;
        }

        $stock->update(['low_stock_threshold' => $threshold]);
        $adjust = $this->nullableInt($row['adjust_to'] ?? null);
        if ($adjust === null) {
            return;
        }
        if ($adjust < $stock->qty_reserved) {
            throw ValidationException::withMessages([
                'variants' => 'El stock físico no puede ser menor que lo reservado.',
            ]);
        }
        $this->inventory->adjust($stock->fresh(), $adjust, $note ?: 'Ajuste desde el producto');
    }

    /** @param  array<string, mixed>  $input */
    private function syncSimpleStock(Product $product, array $input): void
    {
        $stock = $product->defaultStockItem()->first();
        $threshold = $this->nullableInt($input['simple_low_stock'] ?? null) ?? $stock?->low_stock_threshold ?? 3;
        $note = $this->blank($input['stock_note'] ?? null);

        if (! $stock) {
            $stock = StockItem::query()->create([
                'product_id' => $product->id,
                'product_variant_id' => null,
                'qty_on_hand' => 0,
                'qty_reserved' => 0,
                'low_stock_threshold' => $threshold,
            ]);
            $initial = $this->nullableInt($input['simple_initial_qty'] ?? null) ?? 0;
            if ($initial > 0) {
                $this->inventory->inbound($stock, $initial, $note ?: 'Stock inicial');
            }

            return;
        }

        $stock->update(['low_stock_threshold' => $threshold]);
        $adjust = $this->nullableInt($input['simple_adjust_to'] ?? null);
        if ($adjust === null) {
            return;
        }
        if ($adjust < $stock->qty_reserved) {
            throw ValidationException::withMessages([
                'simple_adjust_to' => 'El stock físico no puede ser menor que lo reservado.',
            ]);
        }
        $this->inventory->adjust($stock->fresh(), $adjust, $note ?: 'Ajuste desde el producto');
    }

    /** @param  array<string, mixed>  $row */
    private function variantRowIsFilled(array $row): bool
    {
        foreach (['talle', 'color', 'estampado', 'sku'] as $key) {
            if ($this->blank($row[$key] ?? null) !== null) {
                return true;
            }
        }

        return false;
    }

    private function attributeValueId(string $slug, string $name, string $raw): int
    {
        $value = trim($raw);
        $attribute = Attribute::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'sort_order' => 0],
        );
        $valueSlug = Str::slug($value);
        if ($valueSlug === '') {
            $valueSlug = 'v-'.substr(md5($value), 0, 8);
        }
        $nextOrder = (int) AttributeValue::query()->where('attribute_id', $attribute->id)->max('sort_order') + 1;

        return AttributeValue::query()->firstOrCreate(
            ['attribute_id' => $attribute->id, 'slug' => $valueSlug],
            ['value' => $value, 'sort_order' => $nextOrder],
        )->id;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'producto';
        $slug = $base;
        $suffix = 2;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function uniqueSku(string $sku): string
    {
        $base = $this->normalizeSku($sku) ?? 'SKU';
        $candidate = $base;
        $suffix = 2;
        while ($this->skuTaken($candidate)) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function skuTaken(string $sku, ?int $ignoreProductId = null, ?int $ignoreVariantId = null): bool
    {
        $products = Product::withTrashed()->where('sku', $sku);
        if ($ignoreProductId) {
            $products->where('id', '!=', $ignoreProductId);
        }
        if ($products->exists()) {
            return true;
        }

        $variants = ProductVariant::query()->where('sku', $sku);
        if ($ignoreVariantId) {
            $variants->where('id', '!=', $ignoreVariantId);
        }

        return $variants->exists();
    }

    private function normalizeSku(mixed $sku): ?string
    {
        $sku = strtoupper(trim((string) $sku));

        return $sku === '' ? null : $sku;
    }

    private function blank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** @param  array<int, mixed>  $ids */
    private function syncExtraCategories(Product $product, array $ids): void
    {
        $valid = Category::query()
            ->where('kind', 'extra')
            ->whereIn('id', array_map('intval', $ids))
            ->pluck('id')
            ->all();
        $product->extraCategories()->sync($valid);
    }

    private function positiveInt(mixed $value): ?int
    {
        $int = $this->nullableInt($value);

        return $int !== null && $int > 0 ? $int : null;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }
}
