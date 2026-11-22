<?php

namespace App\Http\Controllers;

use App\Models\HeldSale;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeldSaleController extends Controller
{
    /**
     * Sales parked by the authenticated cashier.
     */
    public function index(Request $request): JsonResponse
    {
        $held = HeldSale::where('user_id', $request->user()->id)
            ->with('customer')
            ->latest()
            ->get();

        return response()->json(['data' => $held]);
    }

    /**
     * Park a cart. Prices are re-read from the database, never trusted from the client.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $ids = collect($data['items'])->pluck('product_id')->all();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        $subtotal = 0.0;
        $items = [];

        foreach ($data['items'] as $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                continue;
            }

            $price = $product->isPromotionActive()
                ? (float) $product->compare_at_price
                : (float) $product->price;
            $lineTotal = round($price * $item['quantity'], 2);
            $subtotal += $lineTotal;

            $items[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'price' => $price,
                'effective_price' => $price,
                'quantity' => (int) $item['quantity'],
                'line_total' => $lineTotal,
            ];
        }

        $discountPercent = (float) ($data['discount_percent'] ?? 0);
        $held = HeldSale::create([
            'user_id' => $request->user()->id,
            'customer_id' => $data['customer_id'] ?? null,
            'name' => $data['name'],
            'items' => $items,
            'subtotal' => $subtotal,
            'discount_amount' => round($subtotal * $discountPercent / 100, 2),
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'message' => 'Sale held successfully.',
            'data' => $held,
        ], 201);
    }

    public function destroy(Request $request, HeldSale $heldSale): JsonResponse
    {
        if ($heldSale->user_id !== $request->user()->id) {
            abort(403, 'You can only delete your own held sales.');
        }

        $heldSale->delete();

        return response()->json(['message' => 'Held sale deleted.']);
    }
}
