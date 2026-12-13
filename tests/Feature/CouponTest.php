<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentModality;
use App\Exceptions\CouponException;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_coupon_discounts_products_and_blocks_invalid_cases(): void
    {
        $product = $this->product();
        $coupon = Coupon::query()->create([
            'code' => 'NAVIDAD10',
            'description' => 'Navidad',
            'percent' => 10,
            'max_uses' => 2,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-12-10 12:00:00');
        $coupons = app(CouponService::class);
        $this->assertSame('Ese cupón no existe.', $coupons->quote('NO-EXISTE', PaymentModality::Transfer, 10000)['error']);

        Carbon::setTestNow('2026-11-30 12:00:00');
        $this->assertSame('Ese cupón todavía no está vigente.', $coupons->quote('navidad10', PaymentModality::Transfer, 10000)['error']);

        Carbon::setTestNow('2027-01-01 12:00:00');
        $this->assertSame('Ese cupón está vencido.', $coupons->quote('NAVIDAD10', PaymentModality::Transfer, 10000)['error']);

        Carbon::setTestNow('2026-12-10 12:00:00');
        $coupon->update(['is_active' => false]);
        $this->assertSame('Ese cupón está desactivado.', $coupons->quote('NAVIDAD10', PaymentModality::Transfer, 10000)['error']);
        $coupon->update(['is_active' => true]);

        Setting::set('cash_discount_percent', '0');
        $allowed = $coupons->quote('NAVIDAD10', PaymentModality::Cash, 10000);
        $this->assertNull($allowed['error']);
        $this->assertEquals(1000, $allowed['discount']);
        Setting::set('cash_discount_percent', '10');
        $this->assertSame('El cupón no se combina con el 10% de efectivo.', $coupons->quote('NAVIDAD10', PaymentModality::Cash, 10000)['error']);
        Setting::set('cash_discount_percent', '0');

        $cart = app(CartService::class);
        $cart->add($product->id, null, 1);
        $cart->setModality(PaymentModality::Transfer);
        $cart->setCoupon('navidad10');

        $order = app(OrderService::class)->createFromCheckout($this->checkoutData('Bahía Blanca'));
        $order->refresh();
        $this->assertEquals(1000, (float) $order->coupon_discount);
        $this->assertEquals(9000, (float) $order->total);
        $this->assertEquals(0, (float) $order->shipping_cost);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $cart->add($product->id, null, 1);
        $cart->setModality(PaymentModality::List);
        $cart->setCoupon('NAVIDAD10');
        $second = app(OrderService::class)->createFromCheckout($this->checkoutData('Otra ciudad'))->fresh();
        $this->assertEquals(1200, (float) $second->coupon_discount);
        $this->assertEquals(
            round((float) $second->subtotal - (float) $second->coupon_discount + (float) $second->shipping_cost, 2),
            (float) $second->total
        );

        app(OrderService::class)->transition($order, OrderStatus::Cancelled, 'Prueba');
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('coupon_redemptions', [
            'order_id' => $order->id,
            'status' => 'released',
        ]);

        $coupon->update(['used_count' => 2, 'max_uses' => 2]);
        $cart->add($product->id, null, 1);
        $cart->setModality(PaymentModality::Transfer);
        $cart->setCoupon('NAVIDAD10');
        $this->expectException(CouponException::class);
        app(OrderService::class)->createFromCheckout($this->checkoutData('Bahía Blanca'));
    }

    public function test_last_use_cannot_be_redeemed_twice(): void
    {
        $product = $this->product();
        Coupon::query()->create([
            'code' => 'UNICO',
            'percent' => 15,
            'max_uses' => 1,
            'is_active' => true,
        ]);
        $cart = app(CartService::class);
        $cart->add($product->id, null, 1);
        $cart->setModality(PaymentModality::Transfer);
        $cart->setCoupon('UNICO');
        app(OrderService::class)->createFromCheckout($this->checkoutData('Bahía Blanca'));

        $cart->add($product->id, null, 1);
        $cart->setCoupon('UNICO');
        try {
            app(OrderService::class)->createFromCheckout($this->checkoutData('Bahía Blanca'));
            $this->fail('El segundo uso tenía que rechazarse.');
        } catch (CouponException $e) {
            $this->assertSame('Ese cupón ya alcanzó el límite de usos.', $e->getMessage());
        }

        $this->assertSame(1, Coupon::query()->where('code', 'UNICO')->value('used_count'));
        $this->assertSame(1, \App\Models\Order::query()->count());
    }

    private function product(): Product
    {
        $category = Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas-'.uniqid(), 'sort_order' => 1]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Malla test',
            'slug' => 'malla-test-'.uniqid(),
            'sku' => 'MALLA-'.uniqid(),
            'transfer_price' => 10000,
            'list_price' => 12000,
            'is_published' => true,
            'has_variants' => false,
        ]);
        StockItem::query()->create([
            'product_id' => $product->id,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'low_stock_threshold' => 1,
        ]);

        return $product;
    }

    /** @return array<string, string> */
    private function checkoutData(string $city): array
    {
        return [
            'customer_name' => 'Ana',
            'customer_email' => 'ana-'.uniqid().'@test.test',
            'customer_phone' => '223000',
            'shipping_street' => 'Calle 1',
            'shipping_city' => $city,
            'shipping_province' => 'Buenos Aires',
            'shipping_postal_code' => '8000',
        ];
    }
}
