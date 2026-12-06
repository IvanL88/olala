<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;

class InventoryService
{
    public function recordMovement(
        StockItem $stockItem,
        StockMovementType $type,
        int $quantity,
        ?int $orderId = null,
        ?string $notes = null,
    ): StockMovement {
        return StockMovement::query()->create([
            'stock_item_id' => $stockItem->id,
            'type' => $type,
            'quantity' => $quantity,
            'order_id' => $orderId,
            'user_id' => Auth::id(),
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    public function inbound(StockItem $stockItem, int $quantity, ?string $notes = null): void
    {
        $stockItem->increment('qty_on_hand', $quantity);
        $this->recordMovement($stockItem, StockMovementType::Inbound, $quantity, null, $notes);
    }

    public function adjust(StockItem $stockItem, int $newOnHand, ?string $notes = null): void
    {
        $diff = $newOnHand - $stockItem->qty_on_hand;
        if ($diff === 0) {
            return;
        }
        $stockItem->update(['qty_on_hand' => max(0, $newOnHand)]);
        $this->recordMovement($stockItem, StockMovementType::Adjustment, $diff, null, $notes);
    }
}