<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Search customers to attach a sale to a loyalty account.
     */
    public function index(Request $request): JsonResponse
    {
        $customers = Customer::active()
            ->search($request->query('search'))
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'email', 'phone', 'loyalty_points', 'loyalty_tier']);

        return response()->json(['data' => $customers]);
    }
}
