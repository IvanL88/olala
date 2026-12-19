<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BaseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Ellas', 'ellas', 'primary', 'Mallas para nenas', 'images/categories/ellas.png', 1],
            ['Ellos', 'ellos', 'primary', 'Mallas para nenes', 'images/categories/ellos.png', 2],
            ['Ofertas', 'ofertas', 'featured', 'Productos destacados', null, 3],
        ];

        foreach ($categories as [$name, $slug, $kind, $description, $image, $sort]) {
            Category::query()->firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'kind' => $kind,
                'description' => $description,
                'image_path' => $image,
                'sort_order' => $sort,
            ]);
        }

        $attributes = [
            ['Talle', 'talle', ['2', '4', '6', '8', '10', '12', '14']],
            ['Color', 'color', ['Negro', 'Blanco', 'Beige']],
        ];

        foreach ($attributes as [$name, $slug, $values]) {
            $attribute = Attribute::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);

            foreach ($values as $index => $value) {
                AttributeValue::query()->firstOrCreate(
                    ['attribute_id' => $attribute->id, 'slug' => Str::slug($value)],
                    ['value' => $value, 'sort_order' => $index],
                );
            }
        }
    }
}
