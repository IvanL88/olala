<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('catalog.index', $request->query());
    }

    public function suggest(Request $request)
    {
        $term = trim($request->string('q')->toString());
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $items = Product::published()->matchingTerm($term)
            ->with('primaryImage')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'url' => route('product.show', $product->slug),
                'image' => $product->primaryImage?->thumbUrl() ?: $product->primaryImage?->url(),
            ]);

        return response()->json($items);
    }
}
