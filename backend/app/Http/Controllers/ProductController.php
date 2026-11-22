<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Product catalogue for the POS grid. Prices include active promotions.
     */
    public function index(Request $request): JsonResponse
    {
        $products = Product::with('category')
            ->active()
            ->search($request->query('search'))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->query('category_id')))
            ->orderBy('name')
            ->limit(200)
            ->get()
            ->map(function (Product $product) {
                $data = $product->toArray();
                $data['effective_price'] = $product->effective_price;
                $data['on_promotion'] = $product->isPromotionActive();

                return $data;
            });

        return response()->json([
            'data' => $products,
            'meta' => [
                'tax_rate' => Setting::getValue('tax_rate', 0),
                'currency' => Setting::getValue('currency', 'MAD'),
                'max_discount_percent' => $request->user()?->max_discount_percent ?? 0,
            ],
        ]);
    }

    /**
     * Stock/price lookup by barcode, used by the barcode search field.
     */
    public function show(Product $product): JsonResponse
    {
        $product->load('category');

        return response()->json([
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'price' => $product->price,
                'effective_price' => $product->effective_price,
                'stock_quantity' => $product->stock_quantity,
                'track_stock' => $product->track_stock,
                'is_active' => $product->is_active,
                'category' => $product->category,
            ],
        ]);
    }
}
