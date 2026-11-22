<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/**
 * Shared analytics queries and dependency-free report exports.
 */
class ReportService
{
    /**
     * Resolve an inclusive date range, defaulting to the last 30 days.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(Request $request): array
    {
        $to = $request->filled('to')
            ? Carbon::parse($request->query('to'))->endOfDay()
            : now()->endOfDay();
        $from = $request->filled('from')
            ? Carbon::parse($request->query('from'))->startOfDay()
            : $to->copy()->subDays(29)->startOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    /**
     * Headline numbers for the admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function kpis(): array
    {
        $todayStart = now()->startOfDay();
        $yesterdayStart = $todayStart->copy()->subDay();

        $today = $this->salesBetween($todayStart, now()->endOfDay());
        $yesterday = $this->salesBetween($yesterdayStart, $todayStart->copy()->endOfDay());

        $todayRevenue = (float) $today->sum('total');
        $todaySales = (int) $today->count();
        $yesterdayRevenue = (float) $yesterday->sum('total');

        $last30 = $this->salesBetween(now()->subDays(29)->startOfDay(), now()->endOfDay());
        $last30Revenue = (float) $last30->sum('total');
        $last30Sales = (int) $last30->count();

        return [
            'today_revenue' => round($todayRevenue, 2),
            'today_sales' => $todaySales,
            'average_basket' => $last30Sales > 0 ? round($last30Revenue / $last30Sales, 2) : 0,
            'revenue_change_percent' => $yesterdayRevenue > 0
                ? round(($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue * 100, 1)
                : null,
            'low_stock_products' => Product::lowStock()->count(),
            'active_cashiers' => User::role(User::ROLE_CASHIER)->active()->count(),
            'period_revenue' => round($last30Revenue, 2),
            'period_sales' => $last30Sales,
        ];
    }

    /**
     * Revenue/sales buckets for charts. Period: daily|weekly|monthly.
     *
     * @return array<int, array{label: string, revenue: float, sales: int}>
     */
    public function series(Carbon $from, Carbon $to, string $period): array
    {
        $buckets = [];
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lte($to)) {
            $key = $this->bucketKey($cursor, $period);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['label' => $key, 'revenue' => 0.0, 'sales' => 0];
            }

            if ($period === 'daily') {
                $cursor->addDay();
            } elseif ($period === 'weekly') {
                $cursor->addWeek()->startOfWeek();
            } else {
                $cursor->addMonth()->startOfMonth();
            }
        }

        $sales = $this->salesBetween($from, $to)->select('created_at', 'total')->get();

        foreach ($sales as $sale) {
            $key = $this->bucketKey($sale->created_at, $period);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['label' => $key, 'revenue' => 0.0, 'sales' => 0];
            }
            $buckets[$key]['revenue'] += (float) $sale->total;
            $buckets[$key]['sales'] += 1;
        }

        ksort($buckets);

        return array_map(
            fn (array $bucket) => [
                'label' => $bucket['label'],
                'revenue' => round($bucket['revenue'], 2),
                'sales' => $bucket['sales'],
            ],
            array_values($buckets),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function topProducts(Carbon $from, Carbon $to, int $limit = 5): array
    {
        return DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereBetween('sales.created_at', [$from, $to])
            ->where('sales.status', Sale::STATUS_COMPLETED)
            ->select(
                'sale_items.product_id',
                'sale_items.product_name',
                DB::raw('SUM(sale_items.quantity) as quantity'),
                DB::raw('ROUND(SUM(sale_items.line_total), 2) as revenue'),
            )
            ->groupBy('sale_items.product_id', 'sale_items.product_name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function payments(Carbon $from, Carbon $to): array
    {
        return DB::table('payments')
            ->join('sales', 'payments.sale_id', '=', 'sales.id')
            ->whereBetween('sales.created_at', [$from, $to])
            ->where('sales.status', Sale::STATUS_COMPLETED)
            ->where('payments.status', 'completed')
            ->select(
                'payments.method',
                DB::raw('COUNT(*) as count'),
                DB::raw('ROUND(SUM(payments.amount), 2) as total'),
            )
            ->groupBy('payments.method')
            ->orderByDesc('total')
            ->get()
            ->toArray();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function cashiers(Carbon $from, Carbon $to): array
    {
        return Sale::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', Sale::STATUS_COMPLETED)
            ->with('user:id,name')
            ->select(
                'user_id',
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('ROUND(SUM(total), 2) as revenue'),
                DB::raw('ROUND(AVG(total), 2) as average_basket'),
            )
            ->groupBy('user_id')
            ->orderByDesc('revenue')
            ->get()
            ->toArray();
    }

    /**
     * Flat sale rows shared by CSV, XLSX and PDF exports.
     *
     * @return array<int, array<string, mixed>>
     */
    public function exportRows(Carbon $from, Carbon $to): array
    {
        return $this->salesBetween($from, $to)
            ->with(['user:id,name', 'customer:id,name'])
            ->latest()
            ->get()
            ->map(fn (Sale $sale) => [
                'invoice' => $sale->invoice_number,
                'date' => $sale->created_at->format('Y-m-d H:i'),
                'cashier' => $sale->user?->name ?? '—',
                'customer' => $sale->customer?->name ?? '—',
                'status' => $sale->status,
                'subtotal' => (float) $sale->subtotal,
                'discount' => (float) $sale->discount_amount,
                'tax' => (float) $sale->tax_amount,
                'total' => (float) $sale->total,
            ])
            ->toArray();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function toCsv(array $rows): string
    {
        $headers = ['Invoice', 'Date', 'Cashier', 'Customer', 'Status', 'Subtotal', 'Discount', 'Tax', 'Total'];
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $headers, ',', '"', '\\');

        foreach ($rows as $row) {
            fputcsv($handle, array_values($row), ',', '"', '\\');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".($content ?: '');
    }

    /**
     * Minimal XLSX (Office Open XML) writer using ext-zip.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function toXlsx(array $rows): string
    {
        $headers = array_keys($rows[0] ?? [
            'invoice' => '', 'date' => '', 'cashier' => '', 'customer' => '',
            'status' => '', 'subtotal' => '', 'discount' => '', 'tax' => '', 'total' => '',
        ]);

        $all = array_merge([array_combine($headers, $headers) ?: []], $rows);
        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($all as $rowIndex => $row) {
            $sheet .= '<row r="'.($rowIndex + 1).'">';
            foreach ($headers as $columnIndex => $header) {
                $cell = $this->columnName($columnIndex).($rowIndex + 1);
                $value = $row[$header] ?? '';
                $sheet .= '<c r="'.$cell.'" t="inlineStr"><is><t xml:space="preserve">'.$this->xmlEscape((string) $value).'</t></is></c>';
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData></worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Sales" sheetId="1" r:id="rId1"/></sheets></workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';

        $path = tempnam(sys_get_temp_dir(), 'sellio').'.xlsx';
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to build the XLSX export.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        $content = file_get_contents($path);
        @unlink($path);

        return $content === false ? '' : $content;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function toPdf(array $rows, string $title, string $rangeLabel): string
    {
        $lines = [
            ['text' => (string) Setting::getValue('store_name', 'Sellio POS'), 'bold' => true, 'size' => 16],
            ['text' => $title, 'bold' => true, 'size' => 12],
            ['text' => $rangeLabel],
            ['text' => str_repeat('-', 92)],
            ['text' => sprintf('%-20s %-16s %-18s %-10s %10s', 'Invoice', 'Date', 'Cashier', 'Status', 'Total'), 'bold' => true],
        ];

        foreach ($rows as $row) {
            $lines[] = [
                'text' => sprintf(
                    '%-20s %-16s %-18s %-10s %10s',
                    substr((string) $row['invoice'], 0, 20),
                    substr((string) $row['date'], 0, 16),
                    substr((string) $row['cashier'], 0, 18),
                    substr((string) $row['status'], 0, 10),
                    number_format((float) $row['total'], 2, '.', ' '),
                ),
            ];
        }

        $total = array_sum(array_column($rows, 'total'));
        $lines[] = ['text' => str_repeat('-', 92)];
        $lines[] = ['text' => sprintf('%-64s %10s', 'TOTAL', number_format((float) $total, 2, '.', ' ')), 'bold' => true];
        $lines[] = ['text' => 'Generated by Sellio POS on '.now()->format('Y-m-d H:i')];

        $lineCount = count($lines);
        $height = max(842, 36 + $lineCount * 15 + 40);

        return app(PdfDocumentService::class)->render($lines, 595, $height);
    }

    private function salesBetween(Carbon $from, Carbon $to)
    {
        return Sale::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', Sale::STATUS_COMPLETED);
    }

    private function bucketKey(Carbon $date, string $period): string
    {
        if ($period === 'weekly') {
            return $date->copy()->startOfWeek()->format('Y-m-d');
        }
        if ($period === 'monthly') {
            return $date->copy()->startOfMonth()->format('Y-m');
        }

        return $date->copy()->format('Y-m-d');
    }

    private function columnName(int $index): string
    {
        $name = '';
        $index += 1;

        while ($index > 0) {
            $index -= 1;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private function xmlEscape(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
