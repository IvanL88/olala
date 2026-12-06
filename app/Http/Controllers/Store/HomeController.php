<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\HomeSlide;
use App\Models\Product;
use App\Models\Setting;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::query()->where('is_active', true)->whereIn('kind', ['primary', 'extra'])->orderBy('sort_order')->get();
        $featured = Product::published()->with('primaryImage', 'category')->where('is_featured', true)->take(8)->get();
        $news = Product::published()->with('primaryImage', 'category')->where('is_new', true)->take(8)->get();
        $slides = HomeSlide::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        return view('store.home', [
            'categories' => $categories,
            'featured' => $featured,
            'news' => $news,
            'slides' => $slides,
            'promoText' => Setting::get('promo_bar_text', 'Efectivo −10% | Transferencia (precio actual) | 3 cuotas sin interés | Envío gratis en Bahía Blanca'),
            'whatsapp' => Setting::get('whatsapp_number', '5492915551234'),
        ]);
    }
}