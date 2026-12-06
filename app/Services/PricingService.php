<?php

namespace App\Services;

use App\Enums\PaymentModality;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;

class PricingService
{
    public function cashDiscountPercent(): float
    {
        return (float) Setting::get('cash_discount_percent', '10');
    }

    public function transferPrice(Product $product, ?ProductVariant $variant = null): float
    {
        if ($variant) {
            return $variant->transferPriceForProduct();
        }

        return (float) $product->transfer_price;
    }

    public function listPrice(Product $product, ?ProductVariant $variant = null): float
    {
        if ($variant) {
            return $variant->listPriceForProduct();
        }

        return (float) $product->list_price;
    }

    public function priceForModality(Product $product, PaymentModality $modality, ?ProductVariant $variant = null): float
    {
        $transfer = $this->transferPrice($product, $variant);

        return match ($modality) {
            PaymentModality::Transfer => round($transfer, 2),
            PaymentModality::Cash => round($transfer * (1 - $this->cashDiscountPercent() / 100), 2),
            PaymentModality::List => round($this->listPrice($product, $variant), 2),
        };
    }

    public function formatPrices(Product $product, ?ProductVariant $variant = null): array
    {
        return [
            'transfer' => $this->priceForModality($product, PaymentModality::Transfer, $variant),
            'cash' => $this->priceForModality($product, PaymentModality::Cash, $variant),
            'list' => $this->priceForModality($product, PaymentModality::List, $variant),
        ];
    }
}