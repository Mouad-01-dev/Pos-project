<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminStockController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate(['filter' => ['nullable', 'in:all,low,out']])['filter'] ?? 'all';

        $query = Product::with('category');

        if ($filter === 'low') {
            $query->lowStock();
        } elseif ($filter === 'out') {
            $query->outOfStock();
        }

        $products = $query->orderBy('stock_quantity')->paginate(15)->withQueryString();
        $lowCount = Product::lowStock()->count();
        $outCount = Product::outOfStock()->count();
        $value = (float) DB::table('products')->sum(DB::raw('price * stock_quantity'));

        return view('admin.stock.index', compact('products', 'lowCount', 'outCount', 'value', 'filter'));
    }

    public function movements()
    {
        $movements = StockMovement::with(['product', 'user'])->latest()->paginate(20);

        return view('admin.stock.movements', compact('movements'));
    }

    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,out,adjustment'],
            'quantity' => ['required', 'integer'],
            'reason' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        if ($data['type'] !== 'adjustment' && $data['quantity'] < 1) {
            return back()->withErrors(['quantity' => 'La quantité doit être positive.'])->withInput();
        }

        try {
            DB::transaction(fn () => StockMovement::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'quantity' => $data['quantity'],
                'reason' => $data['reason'] ?? null,
                'reference' => $data['reference'] ?? null,
            ]));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['quantity' => $exception->getMessage()])->withInput();
        }

        ActivityLog::record('stock.adjust', 'stock', 'Ajustement stock : '.$product->name);

        return back()->with('success', 'Mouvement de stock enregistré.');
    }

    public function updateThreshold(Request $request, Product $product)
    {
        $data = $request->validate([
            'alert_threshold' => ['required', 'integer', 'min:0'],
        ]);

        $product->update($data);
        ActivityLog::record('stock.threshold', 'stock', 'Seuil modifié pour '.$product->name);

        return back()->with('success', 'Seuil d\'alerte mis à jour.');
    }
}
