<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockDashboardController extends Controller
{
    public function index()
    {
        $products = Product::count();
        $value = (float) DB::table('products')->sum(DB::raw('price * stock_quantity'));
        $available = Product::where('stock_quantity', '>', 0)->count();
        $lowStock = Product::lowStock()->count();
        $outOfStock = Product::outOfStock()->count();

        $movements = StockMovement::with(['product', 'user'])->latest()->take(8)->get();

        $alerts = Product::where(function ($query) {
            $query->whereColumn('stock_quantity', '<=', 'alert_threshold')
                ->orWhere('stock_quantity', 0);
        })->orderBy('stock_quantity')->take(8)->get();

        return view('stock.dashboard', compact(
            'products', 'value', 'available', 'lowStock', 'outOfStock', 'movements', 'alerts'
        ));
    }
}
