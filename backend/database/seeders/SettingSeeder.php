<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'store_name', 'label' => 'Store name', 'value' => 'Sellio POS', 'type' => 'string', 'group' => 'store'],
            ['key' => 'store_logo', 'label' => 'Store logo', 'value' => '/brand/sellio.png', 'type' => 'string', 'group' => 'store'],
            ['key' => 'store_address', 'label' => 'Store address', 'value' => '123 Market Street, Casablanca', 'type' => 'string', 'group' => 'store'],
            ['key' => 'store_phone', 'label' => 'Store phone', 'value' => '+212 600 000 000', 'type' => 'string', 'group' => 'store'],
            ['key' => 'tax_rate', 'label' => 'VAT rate (%)', 'value' => '20', 'type' => 'number', 'group' => 'tax'],
            ['key' => 'tax_label', 'label' => 'Tax label', 'value' => 'TVA', 'type' => 'string', 'group' => 'tax'],
            ['key' => 'currency', 'label' => 'Currency', 'value' => 'MAD', 'type' => 'string', 'group' => 'format'],
            ['key' => 'receipt_header', 'label' => 'Receipt header', 'value' => 'Thank you for shopping with Sellio', 'type' => 'string', 'group' => 'receipt'],
            ['key' => 'receipt_footer', 'label' => 'Receipt footer', 'value' => 'Returns accepted within 7 days', 'type' => 'string', 'group' => 'receipt'],
            ['key' => 'receipt_width', 'label' => 'Receipt width (mm)', 'value' => '80', 'type' => 'number', 'group' => 'receipt'],
            ['key' => 'loyalty_points_per_currency', 'label' => 'Points earned per currency unit', 'value' => '1', 'type' => 'number', 'group' => 'loyalty'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
