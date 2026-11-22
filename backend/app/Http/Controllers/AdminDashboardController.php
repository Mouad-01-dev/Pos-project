<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function index(ReportService $reports): JsonResponse
    {
        $to = now()->endOfDay();
        $from = now()->subDays(29)->startOfDay();

        return response()->json([
            'kpis' => $reports->kpis(),
            'revenue' => $reports->series(now()->subDays(13)->startOfDay(), $to, 'daily'),
            'payments' => $reports->payments($from, $to),
            'top_products' => $reports->topProducts($from, $to, 5),
            'recent_sales' => \App\Models\Sale::with(['user:id,name', 'customer:id,name'])
                ->latest()
                ->limit(6)
                ->get(),
            'low_stock' => \App\Models\Product::lowStock()
                ->with('category:id,name')
                ->orderBy('stock_quantity')
                ->limit(6)
                ->get(),
        ]);
    }
}
