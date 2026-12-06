<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomeSlideController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\ContactController;
use App\Http\Controllers\Store\CategoryController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/buscar', [SearchController::class, 'index'])->name('search');
Route::get('/buscar/sugerencias', [SearchController::class, 'suggest'])->name('search.suggest');
Route::get('/categoria/{slug}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/contacto', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contacto', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/producto/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/producto/{slug}/envio', [ProductController::class, 'quoteShipping'])->middleware('throttle:30,1')->name('product.quote');

Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
Route::post('/carrito/agregar', [CartController::class, 'add'])->name('cart.add');
Route::post('/carrito/actualizar', [CartController::class, 'update'])->name('cart.update');
Route::delete('/carrito/{index}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/carrito/modalidad', [CartController::class, 'modality'])->name('cart.modality');
Route::post('/carrito/cupon', [CartController::class, 'applyCoupon'])->name('cart.coupon');
Route::delete('/carrito/cupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout/envio', [CheckoutController::class, 'quote'])->middleware('throttle:30,1')->name('checkout.quote');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/pedido/{order}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/categorias', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/categorias/crear', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categorias', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categorias/{category}/editar', [AdminCategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categorias/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::post('/categorias/{category}/estado', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');
        Route::get('/portada', [HomeSlideController::class, 'index'])->name('slides.index');
        Route::get('/portada/crear', [HomeSlideController::class, 'create'])->name('slides.create');
        Route::post('/portada', [HomeSlideController::class, 'store'])->name('slides.store');
        Route::get('/portada/{slide}/editar', [HomeSlideController::class, 'edit'])->name('slides.edit');
        Route::put('/portada/{slide}', [HomeSlideController::class, 'update'])->name('slides.update');
        Route::delete('/portada/{slide}', [HomeSlideController::class, 'destroy'])->name('slides.destroy');
        Route::get('/productos', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/productos/crear', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/productos', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/productos/{product}', [AdminProductController::class, 'show'])->name('products.show');
        Route::get('/productos/{product}/editar', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/productos/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::post('/productos/{product}/duplicar', [AdminProductController::class, 'duplicate'])->name('products.duplicate');
        Route::post('/productos/{product}/publicacion', [AdminProductController::class, 'publish'])->name('products.publish');
        Route::delete('/productos/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/cupones', [AdminCouponController::class, 'index'])->name('coupons.index');
        Route::get('/cupones/crear', [AdminCouponController::class, 'create'])->name('coupons.create');
        Route::post('/cupones', [AdminCouponController::class, 'store'])->name('coupons.store');
        Route::get('/cupones/{coupon}', [AdminCouponController::class, 'show'])->name('coupons.show');
        Route::get('/cupones/{coupon}/editar', [AdminCouponController::class, 'edit'])->name('coupons.edit');
        Route::put('/cupones/{coupon}', [AdminCouponController::class, 'update'])->name('coupons.update');
        Route::post('/cupones/{coupon}/estado', [AdminCouponController::class, 'toggle'])->name('coupons.toggle');
        Route::get('/pedidos', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/pedidos/{order}/estado', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('/inventario', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventario/{stockItem}/ingreso', [InventoryController::class, 'inbound'])->name('inventory.inbound');
        Route::post('/inventario/{stockItem}/ajuste', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::get('/configuracion', [SettingController::class, 'edit'])->name('settings.edit');
        Route::post('/configuracion', [SettingController::class, 'update'])->name('settings.update');
    });
});