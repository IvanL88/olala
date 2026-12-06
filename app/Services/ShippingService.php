<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Support\Money;

class ShippingService
{
    public function __construct(private MiCorreoClient $correo) {}

    public function freeShippingCity(): string
    {
        return (string) Setting::get('free_shipping_city', 'Bahía Blanca');
    }

    public function defaultShippingCost(): float
    {
        return (float) Setting::get('shipping_cost', '4500');
    }

    public function normalizeCity(string $city): string
    {
        return mb_strtolower(trim($city));
    }

    public function isFreeShipping(string $city): bool
    {
        return $this->normalizeCity($city) === $this->normalizeCity($this->freeShippingCity());
    }

    public function costForCity(string $city): float
    {
        return 0.0;
    }

    public function labelForCity(string $city): string
    {
        return $this->isFreeShipping($city) ? 'Gratis' : 'A consultar';
    }

    public function normalizePostalCode(?string $postalCode): string
    {
        return preg_replace('/\D+/', '', (string) $postalCode) ?? '';
    }

    public function labelForOrder(Order $order): string
    {
        if ((float) $order->shipping_cost > 0) {
            return Money::ar((float) $order->shipping_cost);
        }

        if ($this->normalizePostalCode($order->shipping_postal_code) === (string) config('correo.free_postal_code', '8000')) {
            return 'Gratis';
        }

        return 'A consultar';
    }

    /**
     * @param  array<int, array{product: Product, variant: ?ProductVariant, quantity: int}>  $lines
     * @return array{cost: float, label: string, message: string, status: string}
     */
    public function quote(?string $postalCode, array $lines): array
    {
        $cp = $this->normalizePostalCode($postalCode);
        if ($cp === '') {
            return $this->result(0, 'A consultar', 'Ingresá el código postal para calcular el envío.', 'missing_cp');
        }
        if (strlen($cp) !== 4) {
            return $this->result(0, 'A consultar', 'El código postal no es válido.', 'invalid');
        }
        if ($cp === (string) config('correo.free_postal_code', '8000')) {
            return $this->result(0, 'Gratis', 'Envío gratis en Bahía Blanca', 'free');
        }
        if (! $this->correo->enabled()) {
            return $this->result(0, 'A consultar', 'Envío gratis en Bahía Blanca. Resto: a consultar.', 'consult');
        }

        $package = $this->packageForLines($lines);
        if ($package === null) {
            return $this->result(0, 'A consultar', 'No se puede calcular el envío porque falta el peso o las medidas.', 'missing_package');
        }

        $price = $this->correo->lowestRate($cp, $package);
        if ($price === null) {
            return $this->result(0, 'A consultar', 'No hay cotización disponible para ese código postal.', 'unavailable');
        }

        $price = round($price, 2);

        return $this->result($price, Money::ar($price), 'Envío estimado por Correo Argentino.', 'quoted');
    }

    /**
     * Peso sumado. El alto se apila. El ancho y el largo toman el máximo.
     *
     * @param  array<int, array{product: Product, variant: ?ProductVariant, quantity: int}>  $lines
     * @return array{weight: int, height: int, width: int, length: int}|null
     */
    public function packageForLines(array $lines): ?array
    {
        if ($lines === []) {
            return null;
        }

        $weight = 0;
        $height = 0;
        $width = 0;
        $length = 0;
        foreach ($lines as $line) {
            $measure = $this->measure($line['product'], $line['variant'] ?? null);
            if ($measure === null) {
                return null;
            }
            $qty = max(1, (int) $line['quantity']);
            $weight += $measure['weight'] * $qty;
            $height += $measure['height'] * $qty;
            $width = max($width, $measure['width']);
            $length = max($length, $measure['length']);
        }

        return compact('weight', 'height', 'width', 'length');
    }

    /**
     * @return array{weight: int, height: int, width: int, length: int}|null
     */
    public function measure(Product $product, ?ProductVariant $variant): ?array
    {
        $weight = $this->dimension($variant?->weight_grams, $product->weight_grams);
        $height = $this->dimension($variant?->height_cm, $product->height_cm);
        $width = $this->dimension($variant?->width_cm, $product->width_cm);
        $length = $this->dimension($variant?->length_cm, $product->length_cm);
        if ($weight === null || $height === null || $width === null || $length === null) {
            return null;
        }

        return compact('weight', 'height', 'width', 'length');
    }

    private function dimension(mixed $variantValue, mixed $productValue): ?int
    {
        $value = (int) ($variantValue ?: $productValue);

        return $value > 0 ? $value : null;
    }

    /** @return array{cost: float, label: string, message: string, status: string} */
    private function result(float $cost, string $label, string $message, string $status): array
    {
        return [
            'cost' => round($cost, 2),
            'label' => $label,
            'message' => $message,
            'status' => $status,
        ];
    }
}
