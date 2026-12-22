<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierDashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();

        $todayQuery = Sale::where('user_id', $userId)->whereDate('sold_at', today());
        $salesToday = (clone $todayQuery)->count();
        $amountToday = (float) (clone $todayQuery)->sum('total');
        $transactionsToday = (clone $todayQuery)->has('payments')->count();

        $recentSales = Sale::with(['client', 'items.product'])
            ->where('user_id', $userId)
            ->latest('sold_at')
            ->take(6)
            ->get();

        $topProducts = DB::table('sale_details')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->join('products', 'products.id', '=', 'sale_details.product_id')
            ->where('sales.user_id', $userId)
            ->whereDate('sales.sold_at', today())
            ->select(
                'products.name',
                DB::raw('SUM(sale_details.quantity) as total_quantity'),
                DB::raw('SUM(sale_details.subtotal) as total_amount')
            )
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_quantity')
            ->take(5)
            ->get();

        return view('cashier.dashboard', compact(
            'salesToday', 'amountToday', 'transactionsToday', 'recentSales', 'topProducts'
        ));
    }
}
