<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categoryNames = ['Beverages', 'Snacks', 'Groceries', 'Electronics', 'Hygiene'];

        $categories = [];
        foreach ($categoryNames as $name) {
            $slug = Str::slug($name);
            $categories[$slug] = Category::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true]
            );
        }

        foreach (['Global Supply Co' => 'SUP-001', 'Fresh Foods Ltd' => 'SUP-002'] as $name => $code) {
            Supplier::updateOrCreate(
                ['tax_id' => $code],
                [
                    'name' => $name,
                    'contact_name' => fake()->name(),
                    'email' => Str::slug($name).'@example.com',
                    'phone' => '+212 600 000 100',
                    'is_active' => true,
                ]
            );
        }

        $products = [
            ['Mineral Water 1.5L', 'beverages', 5.00, 2.50, '890100000001', 120, 20],
            ['Orange Juice 1L', 'beverages', 12.00, 7.00, '890100000002', 48, 12],
            ['Sparkling Cola 33cl', 'beverages', 7.50, 3.80, '890100000003', 8, 15],
            ['Green Tea 50cl', 'beverages', 9.00, 4.50, '890100000004', 35, 10],
            ['Potato Chips 150g', 'snacks', 15.00, 8.00, '890200000001', 60, 15],
            ['Chocolate Bar 100g', 'snacks', 11.00, 5.50, '890200000002', 4, 10],
            ['Mixed Nuts 200g', 'snacks', 28.00, 17.00, '890200000003', 22, 8],
            ['Basmati Rice 5kg', 'groceries', 65.00, 48.00, '890300000001', 30, 10],
            ['Olive Oil 1L', 'groceries', 85.00, 62.00, '890300000002', 18, 6],
            ['Wireless Mouse', 'electronics', 120.00, 78.00, '890400000001', 14, 5],
            ['USB-C Cable 2m', 'electronics', 35.00, 18.00, '890400000002', 45, 10],
            ['Hand Soap 500ml', 'hygiene', 19.00, 9.50, '890500000001', 3, 8],
        ];

        foreach ($products as [$name, $categorySlug, $price, $cost, $barcode, $stock, $threshold]) {
            Product::updateOrCreate(
                ['barcode' => $barcode],
                [
                    'category_id' => $categories[$categorySlug]->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'price' => $price,
                    'cost' => $cost,
                    'stock_quantity' => $stock,
                    'low_stock_threshold' => $threshold,
                    'track_stock' => true,
                    'is_active' => true,
                ]
            );
        }

        // A live promotion demonstrates promotional pricing in the POS.
        Product::where('barcode', '890100000002')->update([
            'compare_at_price' => 9.50,
            'promotion_starts_at' => now()->subDay(),
            'promotion_ends_at' => now()->addMonth(),
        ]);
    }
}
