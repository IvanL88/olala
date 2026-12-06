<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'promo_bar_text' => 'Efectivo −10% | Transferencia (precio actual) | 3 cuotas sin interés | Envío gratis en Bahía Blanca',
            'whatsapp_number' => '5492915551234',
            'admin_email' => 'admin@olala.test',
            'shipping_cost' => '4500',
            'free_shipping_city' => 'Bahía Blanca',
            'reservation_ttl_hours' => '48',
            'cash_discount_percent' => '10',
        ];

        foreach ($defaults as $key => $value) {
            Setting::set($key, $value);
        }
    }
}