<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminSettingController extends Controller
{
    /**
     * Editable store settings, exposed both as a map and as full rows.
     */
    public function index(): JsonResponse
    {
        $settings = Setting::orderBy('group')->orderBy('label')->get();

        return response()->json([
            'data' => $settings,
            'values' => $settings->pluck('value', 'key'),
        ]);
    }

    /**
     * Update only known keys so arbitrary settings cannot be injected.
     */
    public function update(Request $request): JsonResponse
    {
        $rules = [
            'store_name' => ['sometimes', 'required', 'string', 'max:120'],
            'store_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'store_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'currency' => ['sometimes', 'required', 'string', 'max:10'],
            'tax_rate' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'tax_label' => ['sometimes', 'required', 'string', 'max:30'],
            'receipt_header' => ['sometimes', 'nullable', 'string', 'max:255'],
            'receipt_footer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'receipt_width' => ['sometimes', 'required', 'integer', 'min:58', 'max:80'],
            'loyalty_points_per_currency' => ['sometimes', 'required', 'numeric', 'min:0'],
        ];

        $incoming = $request->only(array_keys($rules));
        if ($incoming === []) {
            throw ValidationException::withMessages(['settings' => ['No supported settings were provided.']]);
        }

        $data = validator($incoming, $rules)->validate();

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        $settings = Setting::orderBy('group')->orderBy('label')->get();

        return response()->json([
            'message' => 'Settings saved successfully.',
            'data' => $settings,
            'values' => $settings->pluck('value', 'key'),
        ]);
    }
}
