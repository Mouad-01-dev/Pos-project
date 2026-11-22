<?php

namespace App\Http\Controllers;

use App\Models\RegisterShift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShiftController extends Controller
{
    /**
     * The register shift currently open for this cashier, if any.
     */
    public function current(Request $request): JsonResponse
    {
        $shift = RegisterShift::where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        return response()->json(['data' => $shift]);
    }

    public function index(Request $request): JsonResponse
    {
        $shifts = RegisterShift::where('user_id', $request->user()->id)
            ->latest('opened_at')
            ->limit(20)
            ->get();

        return response()->json(['data' => $shifts]);
    }

    public function open(Request $request): JsonResponse
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $existing = RegisterShift::where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'opening_cash' => ['You already have an open register shift.'],
            ]);
        }

        $shift = RegisterShift::create([
            'user_id' => $request->user()->id,
            'shift_number' => 'SHIFT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'opened_at' => now(),
            'opening_cash' => $data['opening_cash'],
            'status' => 'open',
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'message' => 'Register opened successfully.',
            'data' => $shift,
        ], 201);
    }

    public function close(Request $request): JsonResponse
    {
        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = RegisterShift::where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->firstOrFail();

        $expected = (float) $shift->opening_cash + (float) $shift->total_cash;
        $closing = (float) $data['closing_cash'];

        $shift->update([
            'status' => 'closed',
            'closed_at' => now(),
            'closing_cash' => $closing,
            'expected_cash' => $expected,
            'notes' => $data['notes'] ?? $shift->notes,
        ]);

        return response()->json([
            'message' => 'Register closed successfully.',
            'data' => [
                'shift' => $shift,
                'difference' => round($closing - $expected, 2),
            ],
        ]);
    }
}
