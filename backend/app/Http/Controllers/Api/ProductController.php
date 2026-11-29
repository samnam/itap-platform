<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    /** GET /api/products (public) */
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Products retrieved successfully',
            'data' => Product::with('variances')->orderBy('id')->get(),
        ]);
    }
}
