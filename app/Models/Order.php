<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentModality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number', 'customer_id', 'status', 'payment_modality',
        'customer_name', 'customer_email', 'customer_phone',
        'shipping_street', 'shipping_city', 'shipping_province', 'shipping_postal_code',
        'subtotal', 'shipping_cost', 'discount_total', 'coupon_code', 'coupon_percent', 'coupon_discount', 'total', 'reserved_until',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_modality' => PaymentModality::class,
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'coupon_percent' => 'decimal:2',
            'coupon_discount' => 'decimal:2',
            'total' => 'decimal:2',
            'reserved_until' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }
}