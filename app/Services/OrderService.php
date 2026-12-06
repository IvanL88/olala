<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentModality;
use App\Exceptions\CouponException;
use App\Exceptions\InsufficientStockException;
use App\Mail\OrderPlacedAdmin;
use App\Mail\OrderPlacedCustomer;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderService
{
    public function __construct(
        private CartService $cart,
        private PricingService $pricing,
        private ShippingService $shipping,
        private ReservationService $reservations,
        private CouponService $coupons,
    ) {}

    public function createFromCheckout(array $data): Order
    {
        $errors = $this->cart->validateStock();
        if ($errors) {
            throw new InsufficientStockException(implode(' ', $errors));
        }

        $modality = $this->cart->modality();
        $lines = $this->cart->detailedLines();
        $subtotal = $this->cart->subtotal();
        $shippingCost = $this->shipping->quote($data['shipping_postal_code'] ?? null, $lines)['cost'];
        $transferSubtotal = collect($lines)->sum(fn ($l) => $this->pricing->priceForModality($l['product'], PaymentModality::Transfer, $l['variant']) * $l['quantity']);
        $discount = round(max(0, $transferSubtotal - $subtotal), 2);
        $quote = $this->coupons->quote($this->cart->couponCode(), $modality, $subtotal);
        if ($quote['error']) {
            throw new CouponException($quote['error']);
        }
        $couponDiscount = $quote['discount'];
        $total = round($subtotal - $couponDiscount + $shippingCost, 2);

        return DB::transaction(function () use ($data, $modality, $lines, $subtotal, $shippingCost, $discount, $couponDiscount, $total, $quote) {
            $customer = Customer::query()->updateOrCreate(
                ['email' => $data['customer_email']],
                ['name' => $data['customer_name'], 'phone' => $data['customer_phone'] ?? null],
            );

            $order = Order::query()->create([
                'number' => $this->nextNumber(),
                'customer_id' => $customer->id,
                'status' => OrderStatus::PendingPayment,
                'payment_modality' => $modality,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_street' => $data['shipping_street'],
                'shipping_city' => $data['shipping_city'],
                'shipping_province' => $data['shipping_province'],
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'discount_total' => $discount,
                'coupon_code' => $quote['coupon']?->code,
                'coupon_percent' => $quote['coupon']?->percent,
                'coupon_discount' => $couponDiscount,
                'total' => $total,
            ]);

            $reserveLines = [];
            foreach ($lines as $line) {
                $product = $line['product'];
                $variant = $line['variant'];
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_label' => $line['variant_label'],
                    'quantity' => $line['quantity'],
                    'payment_modality' => $modality,
                    'unit_transfer_price' => $this->pricing->transferPrice($product, $variant),
                    'unit_list_price' => $this->pricing->listPrice($product, $variant),
                    'unit_price_charged' => $line['unit_charged'],
                    'line_total' => $line['line_total'],
                ]);
                $reserveLines[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $line['quantity'],
                    'product_name' => $product->name,
                ];
            }

            $this->reservations->reserveForOrder($order, $reserveLines);
            if ($quote['coupon']) {
                $amount = $this->coupons->redeem($order, $quote['coupon'], $subtotal, $customer->id);
                $order->update([
                    'coupon_code' => $quote['coupon']->code,
                    'coupon_percent' => $quote['coupon']->percent,
                    'coupon_discount' => $amount,
                    'total' => round($subtotal - $amount + $shippingCost, 2),
                ]);
            }
            $this->recordStatus($order, null, OrderStatus::PendingPayment->value);

            $this->cart->clear();

            Mail::to($order->customer_email)->send(new OrderPlacedCustomer($order));
            $adminEmail = \App\Models\Setting::get('admin_email', 'admin@olala.test');
            Mail::to($adminEmail)->send(new OrderPlacedAdmin($order));

            return $order->fresh(['items']);
        });
    }

    public function transition(Order $order, OrderStatus $to, ?string $notes = null): void
    {
        $from = $order->status;
        if ($from === $to) {
            return;
        }

        if ($to === OrderStatus::PaymentConfirmed && $from === OrderStatus::PendingPayment) {
            $this->reservations->convertToSale($order);
        }

        if ($to === OrderStatus::Cancelled && $from !== OrderStatus::Cancelled) {
            if ($from === OrderStatus::PendingPayment) {
                $this->reservations->releaseOrder($order, $notes);
                $this->coupons->releaseForOrder($order);
            }
        }

        $order->update(['status' => $to]);
        $this->recordStatus($order, $from->value, $to->value, $notes);
    }

    private function recordStatus(Order $order, ?string $from, string $to, ?string $notes = null): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => Auth::id(),
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    private function nextNumber(): string
    {
        return 'OL-'.now()->format('Ymd').'-'.str_pad((string) (Order::max('id') + 1), 4, '0', STR_PAD_LEFT);
    }
}