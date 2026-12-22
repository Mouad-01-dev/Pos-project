<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CashierPosController extends Controller
{
    public function __construct(private SaleService $sales) {}

    public function index()
    {
        $products = Product::active()->with('category')->orderBy('name')->get();
        $categories = Category::active()->orderBy('name')->get();
        $clients = Client::orderBy('name')->get();

        return view('cashier.pos', compact('products', 'categories', 'clients'));
    }

    public function search(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = '%'.($filters['q'] ?? '').'%';

        $products = Product::active()
            ->with('category')
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('barcode', 'like', $term);
            })
            ->orderBy('name')
            ->limit(24)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => (float) $product->price,
                'stock' => $product->stock_quantity,
                'category' => $product->category?->name,
                'image' => $product->image,
            ]);

        return response()->json($products);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,card,mobile'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $sale = $this->sales->checkout($data, $request->user());
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'Vente refusée.',
                'errors' => $exception->errors(),
            ], 422);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Vente enregistrée avec succès.',
            'sale' => $sale,
            'invoice_url' => route('cashier.sales.invoice', $sale),
            'receipt_url' => route('cashier.sales.receipt', $sale),
        ], 201);
    }
}
