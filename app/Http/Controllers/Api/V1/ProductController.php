<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Actions\Storefront\TypoTolerantProductSearchAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(
        Request $request,
        BuildStorefrontProductQuery $productQuery,
        TypoTolerantProductSearchAction $typoSearch,
    ): JsonResponse {
        $search = trim($request->string('q')->toString());
        $perPage = max(1, min(50, (int) $request->integer('per_page', 15)));
        $sort = $request->string('sort', 'newest')->toString();

        $query = $productQuery->base()
            ->with([
                'category:id,name,slug',
                'variants' => fn ($variantQuery) => $variantQuery
                    ->select(['id', 'product_id', 'sku', 'color', 'size', 'price', 'discount_price', 'stock'])
                    ->where('stock', '>', 0),
            ]);

        if ($search !== '') {
            $matchedIds = $typoSearch->matchingIds($search);

            if ($matchedIds !== []) {
                $query->whereIn('products.id', $matchedIds);
            } else {
                $query->matchingStorefrontSearch($search);
            }
        }

        $query->withStorefrontFilters([
            'category' => $request->string('category')->toString() ?: null,
            'brand' => $request->string('brand')->toString() ?: null,
            'min' => $request->filled('min') ? $request->input('min') : null,
            'max' => $request->filled('max') ? $request->input('max') : null,
            'color' => $request->string('color')->toString() ?: null,
            'size' => $request->string('size')->toString() ?: null,
            'rating' => $request->filled('rating') ? $request->input('rating') : null,
        ]);

        $productQuery->applySort($query, $sort);
        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'search' => $search !== '' ? $search : null,
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->storefrontAvailable()
            ->where('slug', $slug)
            ->with([
                'brand:id,name,slug',
                'category:id,name,slug',
                'seller:id,store_name,slug',
                'variants:id,product_id,sku,color,size,price,discount_price,stock',
            ])
            ->withAvg(['reviews as average_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($query) => $query->where('is_approved', true)])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => (new ProductResource($product))->resolve(),
        ]);
    }
}
