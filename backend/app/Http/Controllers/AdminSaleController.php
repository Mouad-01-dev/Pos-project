<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\ReceiptService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sales = Sale::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('cashier_id'), fn ($query) => $query->where('user_id', $request->query('cashier_id')))
            ->when($request->filled('search'), fn ($query) => $query->where('invoice_number', 'like', '%'.$request->query('search').'%'))
            ->with(['user:id,name', 'customer:id,name', 'items', 'payments'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()->json($sales);
    }

    public function show(Sale $sale): JsonResponse
    {
        return response()->json([
            'data' => $sale->load(['items', 'payments', 'customer', 'user', 'shift']),
        ]);
    }

    /**
     * @return Response|StreamedResponse
     */
    public function receipt(Sale $sale, ReceiptService $receiptService)
    {
        $receipt = $receiptService->generate($sale);

        return response($receipt['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$receipt['filename'].'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function cancel(Request $request, Sale $sale, SaleService $saleService): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $updated = $saleService->reverse($sale, 'cancel', $request->user(), $data['reason']);

        return response()->json([
            'message' => 'Sale cancelled; stock restored.',
            'data' => $updated,
        ]);
    }

    public function refund(Request $request, Sale $sale, SaleService $saleService): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $updated = $saleService->reverse($sale, 'refund', $request->user(), $data['reason']);

        return response()->json([
            'message' => 'Sale refunded; stock and payments updated.',
            'data' => $updated,
        ]);
    }
}
