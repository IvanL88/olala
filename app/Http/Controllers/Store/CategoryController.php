<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

class CategoryController extends Controller
{
    public function show(string $slug)
    {
        $category = Category::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $products = Product::published()->with('primaryImage', 'category', 'defaultStockItem');
        if ($category->slug === 'ofertas' || $category->kind === 'featured') {
            $products->where('is_featured', true);
        } elseif ($category->kind === 'extra') {
            $products->whereHas('extraCategories', fn ($query) => $query->where('categories.id', $category->id));
        } else {
            $products->where('category_id', $category->id);
        }
        $products = $products->orderBy('name')->paginate(12);

        return view('store.category', compact('category', 'products'));
    }
}