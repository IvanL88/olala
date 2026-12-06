<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockItem;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'ordersPending' => Order::query()->where('status', OrderStatus::PendingPayment)->count(),
            'productsCount' => Product::count(),
            'lowStock' => StockItem::query()->get()->filter(fn ($i) => $i->isLowStock())->count(),
            'recentOrders' => Order::query()->latest()->take(5)->get(),
        ]);
    }
}