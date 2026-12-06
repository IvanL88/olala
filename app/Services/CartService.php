<?php

namespace App\Services;

use App\Enums\PaymentModality;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockItem;
use Illuminate\Support\Facades\Session;

class CartService
{
    public const SESSION_KEY = 'olala_cart';

    public function __construct(
        private PricingService $pricing,
    ) {}

    public function modality(): PaymentModality
    {
        $value = Session::get(self::SESSION_KEY.'.modality', PaymentModality::Transfer->value);

        return PaymentModality::from($value);
    }

    public function setModality(PaymentModality $modality): void
    {
        Session::put(self::SESSION_KEY.'.modality', $modality->value);
    }

    /** @return array<int, array{product_id:int, variant_id:?int, quantity:int}> */
    public function lines(): array
    {
        return Session::get(self::SESSION_KEY.'.lines', []);
    }

    public function count(): int
    {
        return collect($this->lines())->sum('quantity');
    }

    public function add(int $productId, ?int $variantId, int $quantity = 1): void
    {
        $lines = $this->lines();
        foreach ($lines as &$line) {
            if ($line['product_id'] === $productId && $line['variant_id'] === $variantId) {
                $line['quantity'] += $quantity;
                Session::put(self::SESSION_KEY.'.lines', $lines);

                return;
            }
        }
        $lines[] = ['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => $quantity];
        Session::put(self::SESSION_KEY.'.lines', $lines);
    }

    public function updateQuantity(int $index, int $quantity): void
    {
        $lines = $this->lines();
        if (! isset($lines[$index])) {
            return;
        }
        if ($quantity <= 0) {
            unset($lines[$index]);
            $lines = array_values($lines);
        } else {
            $lines[$index]['quantity'] = $quantity;
        }
        Session::put(self::SESSION_KEY.'.lines', $lines);
    }

    public function remove(int $index): void
    {
        $lines = $this->lines();
        unset($lines[$index]);
        Session::put(self::SESSION_KEY.'.lines', array_values($lines));
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function couponCode(): ?string
    {
        $code = Session::get(self::SESSION_KEY.'.coupon');

        return $code ? (string) $code : null;
    }

    public function setCoupon(?string $code): void
    {
        if ($code === null || $code === '') {
            Session::forget(self::SESSION_KEY.'.coupon');

            return;
        }

        Session::put(self::SESSION_KEY.'.coupon', strtoupper(trim($code)));
    }

  public function detailedLines(): array
    {
        $modality = $this->modality();
        $result = [];

        foreach ($this->lines() as $index => $line) {
            $product = Product::with(['images', 'variants.attributeValues'])->find($line['product_id']);
            if (! $product) {
                continue;
            }
            $variant = $line['variant_id']
                ? ProductVariant::with('attributeValues', 'stockItem')->find($line['variant_id'])
                : null;
            $stockItem = $this->resolveStockItem($product->id, $variant?->id);
            $unitCharged = $this->pricing->priceForModality($product, $modality, $variant);
            $unitDisplay = $modality === PaymentModality::Cash
                ? $this->pricing->transferPrice($product, $variant)
                : $unitCharged;
            $qty = (int) $line['quantity'];
            $result[] = [
                'index' => $index,
                'product' => $product,
                'variant' => $variant,
                'quantity' => $qty,
                'unit_display' => round($unitDisplay, 2),
                'unit_charged' => $unitCharged,
                'unit_price' => $unitCharged,
                'line_total' => round($unitCharged * $qty, 2),
                'available' => $stockItem?->available() ?? 0,
                'variant_label' => $variant?->label(),
            ];
        }

        return $result;
    }

    public function subtotal(): float
    {
        return round(collect($this->detailedLines())->sum('line_total'), 2);
    }

    public function validateStock(): array
    {
        $errors = [];
        foreach ($this->detailedLines() as $line) {
            if ($line['quantity'] > $line['available']) {
                $errors[] = "{$line['product']->name}: solo hay {$line['available']} disponibles.";
            }
        }

        return $errors;
    }

    private function resolveStockItem(int $productId, ?int $variantId): ?StockItem
    {
        return StockItem::query()
            ->where('product_id', $productId)
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
            ->when(! $variantId, fn ($q) => $q->whereNull('product_variant_id'))
            ->first();
    }
}