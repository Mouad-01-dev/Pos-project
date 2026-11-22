<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Read-only category list for cashiers.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Category::active()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }
}
