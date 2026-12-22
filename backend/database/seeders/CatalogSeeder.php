<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Boissons' => 'Eaux, jus, sodas et boissons chaudes',
            'Snacks' => 'Chips, biscuits et encas rapides',
            'Épicerie' => 'Produits alimentaires de consommation courante',
            'Bureau' => 'Fournitures et accessoires de bureau',
            'Électronique' => 'Petits appareils et accessoires',
            'Hygiène' => 'Produits d’hygiène et de nettoyage',
        ];

        foreach ($categories as $name => $description) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'is_active' => true]
            );
        }

        if (Product::count() === 0) {
            Product::factory()->count(40)->create();
        }

        Product::orderBy('id')->limit(4)->get()->each(
            fn (Product $product) => $product->update(['stock_quantity' => 0])
        );

        Product::orderBy('id')->skip(4)->limit(5)->get()->each(
            fn (Product $product) => $product->update(['alert_threshold' => $product->stock_quantity + 2])
        );
    }
}
