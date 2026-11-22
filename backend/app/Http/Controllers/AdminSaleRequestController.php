<?php

namespace App\Http\Controllers;

use App\Models\SaleRequest;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminSaleRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $requests = SaleRequest::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->boolean('pending'), fn ($query) => $query->where('status', 'pending'))
            ->with([
                'sale:id,invoice_number,total,status',
                'requester:id,name',
                'reviewer:id,name',
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()->json($requests);
    }

    public function review(Request $request, SaleRequest $saleRequest, SaleService $saleService): JsonResponse
    {
        if ($saleRequest->status !== 'pending') {
            throw ValidationException::withMessages([
                'request' => ['This change request has already been reviewed.'],
            ]);
        }

        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'approved') {
            $saleService->reverse(
                $saleRequest->sale,
                $saleRequest->type,
                $request->user(),
                $data['review_note'] ?: $saleRequest->reason,
            );
        }

        $saleRequest->update([
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        return response()->json([
            'message' => $data['status'] === 'approved'
                ? 'Request approved and sale updated.'
                : 'Request rejected.',
            'data' => $saleRequest->fresh()->load(['sale', 'requester', 'reviewer']),
        ]);
    }
}
