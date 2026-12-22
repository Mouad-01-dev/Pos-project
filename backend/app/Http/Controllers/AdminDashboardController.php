<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $products = Product::count();
        $clients = Client::count();
        $cashiers = User::whereHas('role', fn ($query) => $query->where('slug', Role::CASHIER))->count();
        $sales = Sale::count();
        $revenue = (float) Sale::where('status', 'completed')->sum('total');
        $lowStock = Product::lowStock()->count();
        $outOfStock = Product::outOfStock()->count();
        $recentSales = Sale::with(['client', 'cashier'])->latest('sold_at')->take(8)->get();
        $activities = ActivityLog::with('user')->latest('created_at')->take(8)->get();
        $chart = $this->salesTrend(7);

        // Performance indicators shown in the animated admin overview strip.
        $todaySales = Sale::whereDate('sold_at', today())->count();
        $todayRevenue = (float) Sale::whereDate('sold_at', today())
            ->where('status', 'completed')
            ->sum('total');
        $yesterdayRevenue = (float) Sale::whereDate('sold_at', today()->subDay())
            ->where('status', 'completed')
            ->sum('total');
        $revenueGrowth = $yesterdayRevenue > 0
            ? (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100
            : ($todayRevenue > 0 ? 100 : 0);

        $completedSales = Sale::where('status', 'completed')->count();
        $averageBasket = $completedSales > 0 ? $revenue / $completedSales : 0;
        $completionRate = $sales > 0 ? round(($completedSales / $sales) * 100) : 0;
        $stockHealth = $products > 0 ? round((($products - $lowStock - $outOfStock) / $products) * 100) : 100;

        $topProduct = SaleDetail::query()
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->join('products', 'products.id', '=', 'sale_details.product_id')
            ->where('sales.status', 'completed')
            ->selectRaw('products.name as name, SUM(sale_details.quantity) as total_qty')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_qty')
            ->first();
        $topProductName = $topProduct?->name ?? '—';
        $topProductQty = (int) ($topProduct?->total_qty ?? 0);

        return view('admin.dashboard', compact(
            'products', 'clients', 'cashiers', 'sales', 'revenue',
            'lowStock', 'outOfStock', 'recentSales', 'activities', 'chart',
            'todaySales', 'todayRevenue', 'revenueGrowth', 'averageBasket',
            'completedSales', 'completionRate', 'stockHealth', 'topProductName', 'topProductQty'
        ));
    }

    public function chartData(Request $request)
    {
        return response()->json($this->salesTrend($this->chartDays($request)));
    }

    public function chartFragment(Request $request)
    {
        $days = $this->chartDays($request);

        return view('admin.partials.sales-chart', [
            'series' => $this->salesTrend($days),
            'days' => $days,
        ]);
    }

    public function settings()
    {
        $settings = Setting::orderBy('group')->orderBy('key')->get();

        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'settings' => ['required', 'array', 'max:50'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            Setting::set($key, $value);
        }

        ActivityLog::record('settings.update', 'paramètres', 'Paramètres de l\'application mis à jour');

        return back()->with('success', 'Paramètres enregistrés avec succès.');
    }

    public function logs()
    {
        $logs = ActivityLog::with('user')->latest('created_at')->paginate(25);

        return view('admin.logs', compact('logs'));
    }

    private function chartDays(Request $request): int
    {
        $days = (int) $request->query('days', 7);

        return in_array($days, [7, 14, 30], true) ? $days : 7;
    }

    private function salesTrend(int $days): array
    {
        $days = in_array($days, [7, 14, 30], true) ? $days : 7;

        $rows = Sale::selectRaw(
            'DATE(sold_at) as day,
             COUNT(*) as sales,
             SUM(CASE WHEN status = ? THEN total ELSE 0 END) as amount',
            ['completed']
        )
            ->where('sold_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        return collect(range($days - 1, 0))->map(function (int $back) use ($rows): array {
            $date = now()->subDays($back);
            $row = $rows->get($date->toDateString());

            return [
                'day' => $date->toDateString(),
                'label' => $date->format('d/m'),
                'sales' => (int) ($row->sales ?? 0),
                'amount' => (float) ($row->amount ?? 0),
            ];
        })->all();
    }
}
