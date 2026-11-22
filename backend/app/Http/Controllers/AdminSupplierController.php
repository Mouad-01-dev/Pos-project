<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminSupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $suppliers = Supplier::withCount('purchaseOrders')
            ->when($request->filled('search'), fn ($query) => $query->where(function ($q) use ($request) {
                $term = '%'.$request->query('search').'%';
                $q->where('name', 'like', $term)->orWhere('contact_name', 'like', $term);
            }))
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $suppliers]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateSupplier($request);
        $supplier = Supplier::create($data);

        return response()->json([
            'message' => 'Supplier created successfully.',
            'data' => $supplier,
        ], 201);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $this->validateSupplier($request, $supplier->id);
        $supplier->update($data);

        return response()->json([
            'message' => 'Supplier updated successfully.',
            'data' => $supplier->fresh(),
        ]);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->purchaseOrders()->exists()) {
            throw ValidationException::withMessages([
                'supplier' => ['This supplier has purchase orders and cannot be deleted.'],
            ]);
        }

        $supplier->delete();

        return response()->json(['message' => 'Supplier deleted successfully.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSupplier(Request $request, ?int $id = null): array
    {
        $ignore = $id ? ','.$id : '';

        return $request->validate([
            'name' => ['required', 'string', 'max:160', 'unique:suppliers,name'.$ignore],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'tax_id' => ['nullable', 'string', 'max:64', 'unique:suppliers,tax_id'.$ignore],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
