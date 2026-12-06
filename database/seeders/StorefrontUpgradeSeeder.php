<?php

namespace Database\Seeders;

use App\Models\HomeSlide;
use App\Models\ProductImage;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class StorefrontUpgradeSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set(
            'promo_bar_text',
            'Efectivo −10% | Transferencia (precio actual) | 3 cuotas sin interés | Envío gratis en Bahía Blanca',
        );

        $photos = collect(range(1, 6))
            ->map(fn (int $n) => "catalog/ref-{$n}.jpg")
            ->filter(fn (string $path) => Storage::disk('public')->exists($path))
            ->values();

        if ($photos->isNotEmpty()) {
            ProductImage::query()
                ->where('path', 'like', 'https://placehold.co/%')
                ->orderBy('id')
                ->get()
                ->each(function (ProductImage $image, int $index) use ($photos) {
                    $image->update([
                        'path' => $photos[$index % $photos->count()],
                        'thumb_path' => null,
                    ]);
                });
        }

        if (HomeSlide::query()->exists()) {
            return;
        }

        $slides = [
            ['Mallas para nenas y nenes', 'slides/hero-1.jpg', '/categoria/ellas', 1],
            ['3 cuotas sin interés', 'slides/hero-2.jpg', '/categoria/ofertas', 2],
            ['Envío gratis en Bahía Blanca', 'slides/hero-3.jpg', '/categoria/ellos', 3],
        ];
        foreach ($slides as [$title, $path, $link, $sort]) {
            if (! Storage::disk('public')->exists($path)) {
                continue;
            }
            HomeSlide::query()->create([
                'title' => $title,
                'image_path' => $path,
                'link_url' => $link,
                'sort_order' => $sort,
                'is_active' => true,
            ]);
        }
    }
}
