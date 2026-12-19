<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Storefront\StorefrontCache;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(StorefrontCache $cache): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $cache->categoriesTree(),
        ]);
    }
}
