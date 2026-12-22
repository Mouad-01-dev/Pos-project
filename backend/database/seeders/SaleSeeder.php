<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    public function run(SaleService $sales): void
    {
        $cashier = User::whereHas('role', fn ($query) => $query->where('slug', Role::CASHIER))->firstOrFail();
        $clients = Client::limit(6)->get();
        $products = Product::where('stock_quantity', '>', 10)->limit(8)->get();

        if ($clients->isEmpty() || $products->count() < 2) {
            return;
        }

        $methods = ['cash', 'card', 'mobile'];

        foreach (range(1, 14) as $index) {
            $items = $products->random(rand(2, 3))->map(fn (Product $product) => [
                'product_id' => $product->id,
                'quantity' => rand(1, 2),
                'discount' => 0,
            ])->all();

            $sale = $sales->checkout([
                'items' => $items,
                'client_id' => $clients->random()->id,
                'payment_method' => $methods[$index % count($methods)],
                'discount' => 0,
            ], $cashier);

            $sale->update(['sold_at' => now()->subDays($index % 7)]);
        }
    }
}
