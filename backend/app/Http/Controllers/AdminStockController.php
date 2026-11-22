<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminStockController extends Controller
{
    /**
     * Current stock levels, optionally limited to low-stock products.
     */
    public function index(Request $request): JsonResponse
    {
        $products = Product::with('category')
            ->search($request->query('search'))
            ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock())
            ->when($request->boolean('tracked_only'), fn ($query) => $query->where('track_stock', true))
            ->orderBy('stock_quantity')
            ->paginate(20)
            ->withQueryString();

        return response()->json($products);
    }

    /**
     * Auditable movement history.
     */
    public function movements(Request $request): JsonResponse
    {
        $movements = StockMovement::with(['product:id,name,barcode', 'user:id,name'])
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->query('product_id')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->query('type')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('to')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return response()->json($movements);
    }

    /**
     * Manual adjustment: signed quantity, logged atomically with the new level.
     */
    public function adjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:adjustment,return,cancellation'],
            'quantity' => ['required', 'integer', 'between:-100000,100000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ((int) $data['quantity'] === 0) {
            throw ValidationException::withMessages(['quantity' => ['The quantity change cannot be zero.']]);
        }

        $result = DB::transaction(function () use ($data, $request) {
            /** @var Product $product */
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $before = (int) $product->stock_quantity;
            $after = $before + (int) $data['quantity'];

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => ["Stock cannot become negative (current: {$before})."],
                ]);
            }

            $product->update(['stock_quantity' => $after]);

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'quantity' => (int) $data['quantity'],
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => 'manual',
                'note' => $data['note'] ?? null,
            ]);

            return [$product->load('category'), $movement];
        });

        return response()->json([
            'message' => 'Stock adjusted successfully.',
            'data' => [
                'product' => $result[0],
                'movement' => $result[1],
            ],
        ]);
    }
}
