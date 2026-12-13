<?php

namespace App\Services;

use App\Enums\PaymentModality;
use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class CouponService
{
    public function __construct(private PricingService $pricing) {}

    public function normalize(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public function find(string $code): ?Coupon
    {
        $normalized = $this->normalize($code);
        if ($normalized === '') {
            return null;
        }

        return Coupon::query()->where('code', $normalized)->first();
    }

    public function rejectionReason(?Coupon $coupon, PaymentModality $modality): ?string
    {
        if ($modality === PaymentModality::Cash && $this->pricing->cashDiscountPercent() > 0) {
            return 'El cupón no se combina con el 10% de efectivo.';
        }
        if (! $coupon) {
            return 'Ese cupón no existe.';
        }
        if (! $coupon->is_active) {
            return 'Ese cupón está desactivado.';
        }

        $today = now()->timezone(config('app.timezone'))->toDateString();
        if ($coupon->starts_on && $today < $coupon->starts_on->toDateString()) {
            return 'Ese cupón todavía no está vigente.';
        }
        if ($coupon->ends_on && $today > $coupon->ends_on->toDateString()) {
            return 'Ese cupón está vencido.';
        }
        if ($coupon->used_count >= $coupon->max_uses) {
            return 'Ese cupón ya alcanzó el límite de usos.';
        }

        return null;
    }

    public function discountFor(float $subtotal, Coupon $coupon): float
    {
        return round(max(0, $subtotal) * ((float) $coupon->percent) / 100, 2);
    }

    /**
     * @return array{coupon: ?Coupon, discount: float, error: ?string}
     */
    public function quote(?string $code, PaymentModality $modality, float $subtotal): array
    {
        if ($this->normalize($code) === '') {
            return ['coupon' => null, 'discount' => 0.0, 'error' => null];
        }

        $coupon = $this->find((string) $code);
        $error = $this->rejectionReason($coupon, $modality);
        if ($error) {
            return ['coupon' => null, 'discount' => 0.0, 'error' => $error];
        }

        return [
            'coupon' => $coupon,
            'discount' => $this->discountFor($subtotal, $coupon),
            'error' => null,
        ];
    }

    public function redeem(Order $order, Coupon $coupon, float $subtotal, int $customerId): float
    {
        $locked = Coupon::query()->whereKey($coupon->id)->lockForUpdate()->first();
        $reason = $this->rejectionReason($locked, $order->payment_modality);
        if ($reason) {
            throw new CouponException($reason);
        }

        $amount = $this->discountFor($subtotal, $locked);
        $locked->increment('used_count');
        CouponRedemption::query()->create([
            'coupon_id' => $locked->id,
            'order_id' => $order->id,
            'customer_id' => $customerId,
            'percent' => $locked->percent,
            'amount' => $amount,
            'status' => 'applied',
        ]);

        return $amount;
    }

    public function releaseForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $redemption = CouponRedemption::query()
                ->where('order_id', $order->id)
                ->where('status', 'applied')
                ->lockForUpdate()
                ->first();
            if (! $redemption) {
                return;
            }

            $coupon = Coupon::query()->whereKey($redemption->coupon_id)->lockForUpdate()->first();
            $redemption->update([
                'status' => 'released',
                'released_at' => now(),
            ]);
            if ($coupon && $coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }
        });
    }
}
