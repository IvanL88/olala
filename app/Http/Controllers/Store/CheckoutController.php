<?php

namespace App\Http\Controllers\Store;

use App\Exceptions\CouponException;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function create(CartService $cart, ShippingService $shipping, CouponService $coupons)
    {
        if (! $cart->lines()) {
            return redirect()->route('cart.index')->with('error', 'Tu carrito está vacío.');
        }
        $errors = $cart->validateStock();
        if ($errors) {
            return redirect()->route('cart.index')->with('error', implode(' ', $errors));
        }

        $subtotal = $cart->subtotal();
        $quote = $coupons->quote($cart->couponCode(), $cart->modality(), $subtotal);
        $lines = $cart->detailedLines();
        $postal = old('shipping_postal_code', '8000');

        return view('store.checkout', [
            'lines' => $lines,
            'modality' => $cart->modality(),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'shippingQuote' => $shipping->quote($postal, $lines),
            'couponQuote' => $quote,
            'couponCode' => $cart->couponCode(),
        ]);
    }

    public function quote(Request $request, CartService $cart, ShippingService $shipping)
    {
        if (! $cart->lines()) {
            return response()->json([
                'cost' => 0,
                'label' => 'A consultar',
                'message' => 'Tu carrito está vacío.',
                'status' => 'empty',
            ], 422);
        }

        return response()->json($shipping->quote((string) $request->input('shipping_postal_code', ''), $cart->detailedLines()));
    }

    public function store(Request $request, OrderService $orders, CartService $cart, ShippingService $shipping)
    {
        if (! $cart->lines()) {
            return redirect()->route('cart.index');
        }

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'required|email|max:120',
            'customer_phone' => 'nullable|string|max:40',
            'shipping_street' => 'required|string|max:200',
            'shipping_city' => 'required|string|max:100',
            'shipping_province' => 'required|string|max:100',
            'shipping_postal_code' => ['required', 'regex:/^\d{4}$/'],
        ], [
            'shipping_postal_code.required' => 'Ingresá el código postal.',
            'shipping_postal_code.regex' => 'El código postal tiene que tener 4 números.',
        ]);

        try {
            $order = $orders->createFromCheckout($data);
        } catch (InsufficientStockException|CouponException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('checkout.confirmation', $order);
    }

    public function confirmation(Order $order)
    {
        $order->load('items');

        return view('store.confirmation', compact('order'));
    }
}