<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleRequest;
use App\Services\ReceiptService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleController extends Controller
{
    /**
     * Only the cashier who created a sale may see it.
     */
    public function index(Request $request): JsonResponse
    {
        $sales = Sale::where('user_id', $request->user()->id)
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('search'), fn ($query) => $query->where('invoice_number', 'like', '%'.$request->query('search').'%'))
            ->with(['customer', 'items'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()->json($sales);
    }

    /**
     * Create a completed sale and decrement stock atomically.
     */
    public function store(Request $request, SaleService $saleService): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_method' => ['required', 'in:cash,card'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $sale = $saleService->create($request->user(), $data);

        return response()->json([
            'message' => 'Sale completed successfully.',
            'data' => $sale,
        ], 201);
    }

    public function show(Request $request, Sale $sale): JsonResponse
    {
        $this->authorizeOwner($request, $sale);

        return response()->json([
            'data' => $sale->load(['items', 'payments', 'customer', 'shift']),
        ]);
    }

    /**
     * Download a printable PDF receipt.
     *
     * @return Response|StreamedResponse
     */
    public function receipt(Request $request, Sale $sale, ReceiptService $receiptService)
    {
        $this->authorizeOwner($request, $sale);
        $receipt = $receiptService->generate($sale);

        return response($receipt['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$receipt['filename'].'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Ask an admin to cancel or refund one of the cashier's own sales.
     */
    public function requestChange(Request $request, Sale $sale): JsonResponse
    {
        $this->authorizeOwner($request, $sale);

        $data = $request->validate([
            'type' => ['required', 'in:cancel,refund'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $saleRequest = SaleRequest::create([
            'sale_id' => $sale->id,
            'requested_by' => $request->user()->id,
            'type' => $data['type'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Request sent to your manager.',
            'data' => $saleRequest,
        ], 201);
    }

    private function authorizeOwner(Request $request, Sale $sale): void
    {
        if ($sale->user_id !== $request->user()->id) {
            abort(403, 'You can only access your own sales.');
        }
    }
}
