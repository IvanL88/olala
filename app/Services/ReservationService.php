<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockItem;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    public function reserveForOrder(Order $order, array $lines): void
    {
        $hours = (int) Setting::get('reservation_ttl_hours', '48');
        $expiresAt = now()->addHours($hours);

        DB::transaction(function () use ($order, $lines, $expiresAt) {
            foreach ($lines as $line) {
                $stockItem = $this->lockStockItem($line['product_id'], $line['variant_id'] ?? null);
                $qty = (int) $line['quantity'];
                if ($stockItem->available() < $qty) {
                    throw new InsufficientStockException("Stock insuficiente para {$line['product_name']}");
                }
                $stockItem->increment('qty_reserved', $qty);
                $this->inventory->recordMovement($stockItem, StockMovementType::Reserve, $qty, $order->id);
                StockReservation::query()->create([
                    'order_id' => $order->id,
                    'stock_item_id' => $stockItem->id,
                    'quantity' => $qty,
                    'status' => 'active',
                    'expires_at' => $expiresAt,
                ]);
            }
            $order->update(['reserved_until' => $expiresAt]);
        });
    }

    public function releaseOrder(Order $order, ?string $notes = null): void
    {
        if ($order->status === OrderStatus::Cancelled) {
            return;
        }

        DB::transaction(function () use ($order, $notes) {
            foreach ($order->reservations()->where('status', 'active')->get() as $reservation) {
                $stockItem = StockItem::query()->lockForUpdate()->find($reservation->stock_item_id);
                if (! $stockItem) {
                    continue;
                }
                $stockItem->decrement('qty_reserved', $reservation->quantity);
                $this->inventory->recordMovement($stockItem, StockMovementType::Release, -$reservation->quantity, $order->id, $notes);
                $reservation->update(['status' => 'released']);
            }
        });
    }

    public function convertToSale(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->reservations()->where('status', 'active')->get() as $reservation) {
                $stockItem = StockItem::query()->lockForUpdate()->find($reservation->stock_item_id);
                if (! $stockItem) {
                    continue;
                }
                $qty = $reservation->quantity;
                $stockItem->decrement('qty_reserved', $qty);
                $stockItem->decrement('qty_on_hand', $qty);
                $this->inventory->recordMovement($stockItem, StockMovementType::Sale, -$qty, $order->id);
                $reservation->update(['status' => 'converted']);
            }
        });
    }

    public function releaseExpired(): int
    {
        $count = 0;
        $orders = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereNotNull('reserved_until')
            ->where('reserved_until', '<', now())
            ->get();

        foreach ($orders as $order) {
            $this->releaseOrder($order, 'Reserva vencida');
            $order->update(['status' => OrderStatus::Cancelled]);
            app(CouponService::class)->releaseForOrder($order);
            $count++;
        }

        return $count;
    }

    private function lockStockItem(int $productId, ?int $variantId): StockItem
    {
        $query = StockItem::query()
            ->where('product_id', $productId)
            ->lockForUpdate();

        if ($variantId) {
            $query->where('product_variant_id', $variantId);
        } else {
            $query->whereNull('product_variant_id');
        }

        $item = $query->first();
        if (! $item) {
            $product = Product::find($productId);
            throw new InsufficientStockException("Sin registro de stock para {$product?->name}");
        }

        return $item;
    }
}