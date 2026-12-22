<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

class CashierSaleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Sale::with(['client', 'items.product'])->where('user_id', auth()->id());

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where('invoice_number', 'like', $term);
        }

        $sales = $query->latest('sold_at')->paginate(15)->withQueryString();

        return view('cashier.sales.index', compact('sales'));
    }

    public function show(Sale $sale)
    {
        $this->ensureOwnership($sale);
        $sale->load(['items.product', 'payments', 'client']);

        return view('cashier.sales.show', compact('sale'));
    }

    public function receipt(Sale $sale)
    {
        $this->ensureOwnership($sale);
        $sale->load(['items.product', 'payments', 'client', 'cashier']);

        return view('cashier.receipt', compact('sale'));
    }

    public function invoice(Sale $sale)
    {
        $this->ensureOwnership($sale);
        $sale->load(['items.product', 'payments', 'client', 'cashier']);

        return view('cashier.invoice', compact('sale'));
    }

    private function ensureOwnership(Sale $sale): void
    {
        abort_unless($sale->user_id === auth()->id(), 403, 'Cette vente ne vous appartient pas.');
    }
}
