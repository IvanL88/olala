<?php

namespace App\Http\Controllers\Store;

use App\Enums\PaymentModality;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\PricingService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cart, ShippingService $shipping, CouponService $coupons)
    {
        $subtotal = $cart->subtotal();

        return view('store.cart', [
            'lines' => $cart->detailedLines(),
            'modality' => $cart->modality(),
            'subtotal' => $subtotal,
            'stockErrors' => $cart->validateStock(),
            'couponQuote' => $coupons->quote($cart->couponCode(), $cart->modality(), $subtotal),
            'couponCode' => $cart->couponCode(),
        ]);
    }

    public function add(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'quantity' => 'integer|min:1|max:99',
        ]);

        $product = Product::published()->findOrFail($data['product_id']);
        $variant = null;
        if ($data['variant_id'] ?? null) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->findOrFail($data['variant_id']);
            $available = $variant->stockItem?->available() ?? 0;
        } elseif ($product->has_variants) {
            return back()->with('error', 'Elegí un talle antes de agregar.');
        } else {
            $available = $product->defaultStockItem?->available() ?? 0;
        }

        $quantity = $data['quantity'] ?? 1;
        $already = collect($cart->lines())->first(function ($line) use ($product, $variant) {
            return $line['product_id'] === $product->id && $line['variant_id'] === $variant?->id;
        });
        if ($available < $quantity + (int) ($already['quantity'] ?? 0)) {
            return back()->with('error', 'No hay stock suficiente.');
        }

        $cart->add($product->id, $variant?->id, $quantity);

        return back()->with('success', 'Producto agregado al carrito.');
    }

    public function update(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'index' => 'required|integer|min:0',
            'quantity' => 'required|integer|min:0|max:99',
        ]);
        $cart->updateQuantity($data['index'], $data['quantity']);

        return redirect()->route('cart.index');
    }

    public function remove(int $index, CartService $cart)
    {
        $cart->remove($index);

        return redirect()->route('cart.index');
    }

    public function modality(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'payment_modality' => 'required|in:transfer,cash,list',
        ]);
        $modality = PaymentModality::from($data['payment_modality']);
        $cart->setModality($modality);
        if ($modality === PaymentModality::Cash && $cart->couponCode() && app(PricingService::class)->cashDiscountPercent() > 0) {
            $cart->setCoupon(null);

            return redirect()->route('cart.index')->with('error', 'El cupón no se combina con el 10% de efectivo. Lo sacamos del carrito.');
        }

        return redirect()->route('cart.index');
    }

    public function applyCoupon(Request $request, CartService $cart, CouponService $coupons)
    {
        if (! $cart->lines()) {
            return redirect()->route('cart.index')->with('error', 'El carrito está vacío.');
        }

        $data = $request->validate([
            'code' => 'required|string|max:40',
        ], [
            'code.required' => 'Ingresá un código de cupón.',
        ]);

        $quote = $coupons->quote($data['code'], $cart->modality(), $cart->subtotal());
        if ($quote['error']) {
            return back()->with('error', $quote['error'])->withInput();
        }

        $cart->setCoupon($quote['coupon']->code);

        return back()->with('success', 'Cupón '.$quote['coupon']->code.' aplicado.');
    }

    public function removeCoupon(CartService $cart)
    {
        $cart->setCoupon(null);

        return back()->with('success', 'Cupón quitado.');
    }
}