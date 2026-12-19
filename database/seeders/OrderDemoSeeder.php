<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentModality;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockReservation;
use Illuminate\Database\Seeder;

class OrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Customer::query()->create([
            'name' => 'María López',
            'email' => 'maria.lopez@ejemplo.com',
            'phone' => '2915559876',
        ]);

        $variantProduct = Product::query()->where('slug', 'remera-crop-olas')->first();
        $variant = ProductVariant::query()->where('product_id', $variantProduct->id)->whereHas('attributeValues', fn ($q) => $q->where('slug', '6'))->first();
        $stockPending = StockItem::query()->where('product_variant_id', $variant->id)->first();

        $pending = $this->createOrder($customer, 'OL-DEMO-0001', OrderStatus::PendingPayment, PaymentModality::Transfer, 18500, 0);
        OrderItem::query()->create([
            'order_id' => $pending->id,
            'product_id' => $variantProduct->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variantProduct->name,
            'variant_label' => $variant->label(),
            'quantity' => 1,
            'payment_modality' => PaymentModality::Transfer,
            'unit_transfer_price' => 18500,
            'unit_list_price' => 22200,
            'unit_price_charged' => 18500,
            'line_total' => 18500,
        ]);
        $stockPending->increment('qty_reserved', 1);
        StockMovement::query()->create([
            'stock_item_id' => $stockPending->id,
            'type' => StockMovementType::Reserve,
            'quantity' => 1,
            'order_id' => $pending->id,
            'created_at' => now(),
        ]);
        StockReservation::query()->create([
            'order_id' => $pending->id,
            'stock_item_id' => $stockPending->id,
            'quantity' => 1,
            'status' => 'active',
            'expires_at' => now()->addHours(48),
        ]);
        $pending->update(['reserved_until' => now()->addHours(48)]);

        $confirmedProduct = Product::query()->where('slug', 'remera-basica-costa')->first();
        $confirmedVariant = ProductVariant::query()->where('product_id', $confirmedProduct->id)->first();
        $stockSale = StockItem::query()->where('product_variant_id', $confirmedVariant->id)->first();
        $confirmed = $this->createOrder($customer, 'OL-DEMO-0002', OrderStatus::PaymentConfirmed, PaymentModality::Cash, 15750, 0);
        OrderItem::query()->create([
            'order_id' => $confirmed->id,
            'product_id' => $confirmedProduct->id,
            'product_variant_id' => $confirmedVariant->id,
            'product_name' => $confirmedProduct->name,
            'variant_label' => $confirmedVariant->label(),
            'quantity' => 1,
            'payment_modality' => PaymentModality::Cash,
            'unit_transfer_price' => 17500,
            'unit_list_price' => 21000,
            'unit_price_charged' => 15750,
            'line_total' => 15750,
        ]);
        StockReservation::query()->create([
            'order_id' => $confirmed->id,
            'stock_item_id' => $stockSale->id,
            'quantity' => 1,
            'status' => 'converted',
            'expires_at' => now()->subDay(),
        ]);
        StockMovement::query()->create([
            'stock_item_id' => $stockSale->id,
            'type' => StockMovementType::Sale,
            'quantity' => -1,
            'order_id' => $confirmed->id,
            'created_at' => now()->subDay(),
        ]);
        $stockSale->decrement('qty_on_hand', 1);

        $cancelledProduct = Product::query()->where('slug', 'hoodie-signature')->first();
        $cancelledVariant = ProductVariant::query()->where('product_id', $cancelledProduct->id)->first();
        $cancelled = $this->createOrder($customer, 'OL-DEMO-0003', OrderStatus::Cancelled, PaymentModality::List, 54000, 4500);
        OrderItem::query()->create([
            'order_id' => $cancelled->id,
            'product_id' => $cancelledProduct->id,
            'product_variant_id' => $cancelledVariant->id,
            'product_name' => $cancelledProduct->name,
            'variant_label' => $cancelledVariant->label(),
            'quantity' => 1,
            'payment_modality' => PaymentModality::List,
            'unit_transfer_price' => 45000,
            'unit_list_price' => 54000,
            'unit_price_charged' => 54000,
            'line_total' => 54000,
        ]);
        StockReservation::query()->create([
            'order_id' => $cancelled->id,
            'stock_item_id' => StockItem::query()->where('product_variant_id', $cancelledVariant->id)->value('id'),
            'quantity' => 1,
            'status' => 'released',
            'expires_at' => now()->subHours(2),
        ]);
        OrderStatusHistory::query()->create([
            'order_id' => $cancelled->id,
            'from_status' => OrderStatus::PendingPayment->value,
            'to_status' => OrderStatus::Cancelled->value,
            'notes' => 'Cliente no confirmó pago',
            'created_at' => now()->subHours(1),
        ]);
    }

    private function createOrder(Customer $customer, string $number, OrderStatus $status, PaymentModality $modality, float $subtotal, float $shipping): Order
    {
        return Order::query()->create([
            'number' => $number,
            'customer_id' => $customer->id,
            'status' => $status,
            'payment_modality' => $modality,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'shipping_street' => 'Sarmiento 2450',
            'shipping_city' => 'Bahía Blanca',
            'shipping_province' => 'Buenos Aires',
            'shipping_postal_code' => '8000',
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'discount_total' => 0,
            'total' => $subtotal + $shipping,
        ]);
    }
}