<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $keys = [
            'promo_bar_text', 'whatsapp_number', 'admin_email', 'shipping_cost',
            'free_shipping_city', 'reservation_ttl_hours', 'cash_discount_percent',
        ];
        $settings = collect($keys)->mapWithKeys(fn ($k) => [$k => Setting::get($k, '')]);

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'promo_bar_text' => 'nullable|string|max:255',
            'whatsapp_number' => 'nullable|string|max:30',
            'admin_email' => 'nullable|email|max:120',
            'shipping_cost' => 'nullable|numeric|min:0',
            'free_shipping_city' => 'nullable|string|max:100',
            'reservation_ttl_hours' => 'nullable|integer|min:1|max:168',
            'cash_discount_percent' => 'nullable|numeric|min:0|max:50',
        ]);

        foreach ($data as $key => $value) {
            Setting::set($key, $value ?? '');
        }

        return back()->with('success', 'Configuración guardada.');
    }
}