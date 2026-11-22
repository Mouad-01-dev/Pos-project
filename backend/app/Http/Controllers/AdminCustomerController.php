<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customers = Customer::search($request->query('search'))
            ->when($request->filled('tier'), fn ($query) => $query->where('loyalty_tier', $request->query('tier')))
            ->withCount('sales')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return response()->json($customers);
    }

    /**
     * Apply a signed delta to the customer's loyalty points.
     */
    public function adjustLoyalty(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'points' => ['required', 'integer', 'between:-100000,100000'],
        ]);

        $result = DB::transaction(function () use ($customer, $data) {
            /** @var Customer $locked */
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $newPoints = (int) $locked->loyalty_points + (int) $data['points'];

            if ($newPoints < 0) {
                throw ValidationException::withMessages([
                    'points' => ["Loyalty balance cannot become negative (current: {$locked->loyalty_points})."],
                ]);
            }

            $locked->update([
                'loyalty_points' => $newPoints,
                'loyalty_tier' => Customer::tierForPoints($newPoints),
            ]);

            return $locked;
        });

        return response()->json([
            'message' => 'Loyalty points updated successfully.',
            'data' => $result,
        ]);
    }
}
