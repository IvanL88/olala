<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index()
    {
        $items = StockItem::query()->with('product', 'variant')->orderBy('product_id')->get();
        $movements = StockMovement::query()->with('stockItem.product')->latest('created_at')->take(50)->get();

        return view('admin.inventory.index', compact('items', 'movements'));
    }

    public function inbound(Request $request, StockItem $stockItem, InventoryService $inventory)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);
        $inventory->inbound($stockItem, $data['quantity'], $data['notes'] ?? 'Ingreso manual');

        return back()->with('success', 'Ingreso registrado.');
    }

    public function adjust(Request $request, StockItem $stockItem, InventoryService $inventory)
    {
        $data = $request->validate([
            'qty_on_hand' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:255',
        ]);
        $inventory->adjust($stockItem, $data['qty_on_hand'], $data['notes'] ?? 'Ajuste manual');

        return back()->with('success', 'Stock ajustado.');
    }
}