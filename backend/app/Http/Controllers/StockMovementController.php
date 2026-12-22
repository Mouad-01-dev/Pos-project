<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:in,out,adjustment'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $query = StockMovement::with(['product', 'user']);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        $movements = $query->latest()->paginate(20)->withQueryString();
        $products = Product::orderBy('name')->get();

        return view('stock.movements.index', compact('movements', 'products'));
    }

    public function create()
    {
        $products = Product::orderBy('name')->get();

        return view('stock.movements.create', compact('products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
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
                'product_id' => $data['product_id'],
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'quantity' => $data['quantity'],
                'reason' => $data['reason'] ?? null,
                'reference' => $data['reference'] ?? null,
            ]));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['quantity' => $exception->getMessage()])->withInput();
        }

        ActivityLog::record('stock.movement', 'stock', 'Mouvement '.strtoupper($data['type']).' enregistré');

        return redirect()->route('stock.movements.index')->with('success', 'Mouvement enregistré avec succès.');
    }
}
