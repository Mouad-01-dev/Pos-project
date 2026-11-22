<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdminReportController extends Controller
{
    public function revenue(Request $request, ReportService $reports): JsonResponse
    {
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly'], true)
            ? (string) $request->query('period')
            : 'daily';
        [$from, $to] = $reports->range($request);
        $series = $reports->series($from, $to, $period);

        return response()->json([
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'series' => $series,
            'total' => round(array_sum(array_column($series, 'revenue')), 2),
            'sales_count' => array_sum(array_column($series, 'sales')),
            'payments' => $reports->payments($from, $to),
        ]);
    }

    public function topProducts(Request $request, ReportService $reports): JsonResponse
    {
        [$from, $to] = $reports->range($request);

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'data' => $reports->topProducts($from, $to, 20),
        ]);
    }

    public function cashiers(Request $request, ReportService $reports): JsonResponse
    {
        [$from, $to] = $reports->range($request);

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'data' => $reports->cashiers($from, $to),
        ]);
    }

    /**
     * Download the filtered sales report as CSV, XLSX or PDF.
     */
    public function export(Request $request, ReportService $reports): Response
    {
        $format = in_array($request->query('format'), ['csv', 'xlsx', 'pdf'], true)
            ? (string) $request->query('format')
            : 'csv';
        [$from, $to] = $reports->range($request);
        $rows = $reports->exportRows($from, $to);
        $rangeLabel = $from->toDateString().' → '.$to->toDateString();

        $content = match ($format) {
            'xlsx' => $reports->toXlsx($rows),
            'pdf' => $reports->toPdf($rows, 'Sales report', $rangeLabel),
            default => $reports->toCsv($rows),
        };

        $mime = match ($format) {
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pdf' => 'application/pdf',
            default => 'text/csv; charset=UTF-8',
        };

        $filename = 'sellio-sales-'.$from->toDateString().'-to-'.$to->toDateString().'.'.$format;

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
