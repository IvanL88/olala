<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $ellas = Category::query()->create([
            'name' => 'Ellas',
            'slug' => 'ellas',
            'kind' => 'primary',
            'description' => 'Mallas para nenas',
            'image_path' => 'images/categories/ellas.png',
            'sort_order' => 1,
        ]);

        $ellos = Category::query()->create([
            'name' => 'Ellos',
            'slug' => 'ellos',
            'kind' => 'primary',
            'description' => 'Mallas para nenes',
            'image_path' => 'images/categories/ellos.png',
            'sort_order' => 2,
        ]);

        Category::query()->create([
            'name' => 'Ofertas',
            'slug' => 'ofertas',
            'kind' => 'featured',
            'description' => 'Productos destacados',
            'sort_order' => 3,
        ]);

        $talle = Attribute::query()->create(['name' => 'Talle', 'slug' => 'talle']);
        $talles = collect(['2', '4', '6', '8', '10', '12', '14'])->map(fn ($v, $i) => AttributeValue::query()->create([
            'attribute_id' => $talle->id,
            'value' => $v,
            'slug' => Str::slug($v),
            'sort_order' => $i,
        ]));

        $color = Attribute::query()->create(['name' => 'Color', 'slug' => 'color']);
        $colores = collect(['Negro', 'Blanco', 'Beige'])->map(fn ($v, $i) => AttributeValue::query()->create([
            'attribute_id' => $color->id,
            'value' => $v,
            'slug' => Str::slug($v),
            'sort_order' => $i,
        ]));

        $catalog = [
            [$ellas, 'Remera crop olas', 18500, 22200, true, true, true, 'mint'],
            [$ellas, 'Buzo ring soft', 42000, 50400, true, true, false, 'lavender'],
            [$ellas, 'Palazzo linen', 35000, 42000, true, false, true, 'coral'],
            [$ellas, 'Musculosa rib', 16500, 19800, true, false, false, 'sun'],
            [$ellas, 'Camisa oversized', 29500, 35400, true, true, false, 'wave'],
            [$ellas, 'Short denim claro', 27500, 33000, true, false, true, 'sky'],
            [$ellas, 'Enterito verano', 48500, 58200, true, true, true, 'periwinkle'],
            [$ellas, 'Cardigan liviano', 38000, 45600, true, false, false, 'mint'],
            [$ellos, 'Remera básica costa', 17500, 21000, true, true, true, 'wave'],
            [$ellos, 'Bermuda cargo arena', 32000, 38400, true, true, false, 'sun'],
            [$ellos, 'Hoodie signature', 45000, 54000, true, true, true, 'ink'],
            [$ellos, 'Pantalón jogger', 36500, 43800, true, false, true, 'lavender'],
            [$ellos, 'Camiseta estampada', 19500, 23400, true, false, false, 'coral'],
            [$ellos, 'Short baño print', 21000, 25200, true, true, false, 'mint'],
            [$ellos, 'Chomba piqué', 28500, 34200, true, false, true, 'periwinkle'],
            [$ellos, 'Buzo cierre Olala', 49500, 59400, false, false, false, 'sky'],
        ];

        foreach ($catalog as $index => [$cat, $name, $transfer, $list, $published, $featured, $isNew, $tone]) {
            $slug = Str::slug($name);
            $product = Product::query()->create([
                'category_id' => $cat->id,
                'name' => $name,
                'slug' => $slug,
                'description' => "Malla para que los peques disfruten el agua con comodidad, protección y color.",
                'transfer_price' => $transfer,
                'list_price' => $list,
                'is_published' => $published,
                'is_featured' => $featured,
                'is_new' => $isNew,
                'has_variants' => $index !== 15,
            ]);

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => 'catalog/ref-'.(($index % 6) + 1).'.jpg',
                'alt' => $name,
                'sort_order' => 0,
                'is_primary' => true,
            ]);

            if ($product->has_variants) {
                $withColor = in_array($index, [0, 2, 8, 10], true);
                foreach ($talles as $t) {
                    $sku = strtoupper(Str::slug($slug).'-'.$t->slug.($withColor ? '-NEG' : ''));
                    $variant = ProductVariant::query()->create([
                        'product_id' => $product->id,
                        'sku' => $sku,
                        'is_active' => true,
                    ]);
                    $variant->attributeValues()->attach($t->id);
                    if ($withColor) {
                        $variant->attributeValues()->attach($colores->first()->id);
                    }

                    $qty = match (true) {
                        $index === 7 && $t->value === '2' => 0,
                        $index === 5 && $t->value === '14' => 1,
                        default => random_int(4, 18),
                    };

                    $stock = StockItem::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant->id,
                        'qty_on_hand' => $qty,
                        'qty_reserved' => 0,
                        'low_stock_threshold' => 3,
                    ]);
                    StockMovement::query()->create([
                        'stock_item_id' => $stock->id,
                        'type' => StockMovementType::Inbound,
                        'quantity' => $qty,
                        'notes' => 'Stock inicial demo',
                        'created_at' => now(),
                    ]);
                }
            } else {
                $stock = StockItem::query()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => null,
                    'qty_on_hand' => 0,
                    'qty_reserved' => 0,
                    'low_stock_threshold' => 2,
                ]);
                StockMovement::query()->create([
                    'stock_item_id' => $stock->id,
                    'type' => StockMovementType::Inbound,
                    'quantity' => 0,
                    'notes' => 'Sin stock demo',
                    'created_at' => now(),
                ]);
            }
        }
    }
}