<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAlertController extends Controller
{
    public function index()
    {
        $lowStock = Product::lowStock()->with('category')->orderBy('stock_quantity')->get();
        $outOfStock = Product::outOfStock()->with('category')->orderBy('name')->get();

        return view('stock.alerts.index', compact('lowStock', 'outOfStock'));
    }

    public function updateThreshold(Request $request, Product $product)
    {
        $data = $request->validate([
            'alert_threshold' => ['required', 'integer', 'min:0'],
        ]);

        $product->update($data);
        ActivityLog::record('stock.threshold', 'stock', 'Seuil d\'alerte modifié : '.$product->name);

        return back()->with('success', 'Seuil d\'alerte mis à jour.');
    }

    public function mostDemanded()
    {
        $products = DB::table('sale_details')
            ->join('products', 'products.id', '=', 'sale_details.product_id')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->whereDate('sales.sold_at', '>=', now()->subDays(30)->toDateString())
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('SUM(sale_details.quantity) as total_quantity'),
                DB::raw('SUM(sale_details.subtotal) as total_amount')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('total_quantity')
            ->limit(20)
            ->get();

        return view('stock.demand', compact('products'));
    }
}
