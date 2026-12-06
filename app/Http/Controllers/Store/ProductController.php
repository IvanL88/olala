<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\PricingService;
use App\Services\ShippingService;
use App\Support\Sizes;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(string $slug, PricingService $pricing)
    {
        $product = Product::published()
            ->where('slug', $slug)
            ->with(['images', 'category', 'variants.attributeValues.attribute', 'variants.stockItem', 'variants.images', 'defaultStockItem'])
            ->firstOrFail();

        $prices = $pricing->formatPrices($product);
        $variants = $product->variants
            ->where('is_active', true)
            ->sortBy(fn ($variant) => [
                Sizes::rank($variant->attributeValues->first(fn ($value) => $value->attribute?->slug === 'talle')?->value),
                $variant->label(),
            ])
            ->values();

        return view('store.product', compact('product', 'prices', 'pricing', 'variants'));
    }

    public function quoteShipping(Request $request, string $slug, ShippingService $shipping)
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $variant = null;
        if ($request->filled('variant_id')) {
            $variant = $product->variants()->where('is_active', true)->find($request->integer('variant_id'));
        }
        $quantity = max(1, (int) $request->input('quantity', 1));

        return response()->json($shipping->quote((string) $request->input('shipping_postal_code', ''), [[
            'product' => $product,
            'variant' => $variant,
            'quantity' => $quantity,
        ]]));
    }
}