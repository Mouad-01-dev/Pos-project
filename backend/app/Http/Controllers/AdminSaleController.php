<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

class AdminSaleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = Sale::with(['client', 'cashier']);

        if (! empty($filters['from'])) {
            $query->whereDate('sold_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('sold_at', '<=', $filters['to']);
        }

        $sales = $query->latest('sold_at')->paginate(15)->withQueryString();
        $revenue = (float) Sale::where('status', 'completed')->sum('total');
        $count = Sale::count();
        $average = $count > 0 ? $revenue / $count : 0;

        return view('admin.sales.index', compact('sales', 'revenue', 'count', 'average'));
    }

    public function show(Sale $sale)
    {
        $sale->load(['items.product', 'payments', 'client', 'cashier']);

        return view('admin.sales.show', compact('sale'));
    }

    public function invoice(Sale $sale)
    {
        $sale->load(['items.product', 'payments', 'client', 'cashier']);

        return view('admin.sales.invoice', compact('sale'));
    }

    public function revenue()
    {
        return response()->json($this->dailyRevenue());
    }

    private function dailyRevenue(): array
    {
        $rows = Sale::selectRaw('DATE(sold_at) as day, COUNT(*) as sales, SUM(total) as amount')
            ->where('sold_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        return collect(range(6, 0))->map(function (int $back) use ($rows): array {
            $date = now()->subDays($back);
            $row = $rows->get($date->toDateString());

            return [
                'label' => $date->format('d/m'),
                'amount' => (float) ($row->amount ?? 0),
            ];
        })->all();
    }
}
