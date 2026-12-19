<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Actions\Storefront\GetProductFilterOptions;
use App\Actions\Storefront\StorefrontCache;
use App\Actions\Storefront\TypoTolerantProductSearchAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CatalogFilterRequest;
use App\Http\Resources\ProductCardResource;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(
        CatalogFilterRequest $request,
        GetProductFilterOptions $filterOptions,
        StorefrontCache $cache,
        BuildStorefrontProductQuery $productQuery,
        TypoTolerantProductSearchAction $typoSearch,
    ): Response {
        $search = trim($request->string('q')->toString());
        $filters = $request->catalogFilters();
        $sort = $request->catalogSort();

        if ($search !== '') {
            $matchedIds = $typoSearch->matchingIds($search);

            $searchBuilder = $productQuery->base()
                ->when(
                    $matchedIds !== [],
                    fn ($query) => $query->whereIn('products.id', $matchedIds),
                    fn ($query) => $query->matchingStorefrontSearch($search),
                )
                ->withStorefrontFilters($filters);

            $productQuery->applySort($searchBuilder, $sort);

            return Inertia::render('Storefront/Home', [
                'search' => $search,
                'searchResults' => $productQuery->paginate($searchBuilder, 24),
                'filters' => [
                    'category' => $filters['category'],
                    'brand' => $filters['brand'],
                    'min' => $filters['min'],
                    'max' => $filters['max'],
                    'color' => $filters['color'],
                    'size' => $filters['size'],
                    'rating' => $filters['rating'],
                ],
                'sort' => $sort,
                'filterOptions' => $filterOptions->handle(),
                'banners' => [],
                'featuredCategories' => [],
                'bestSellers' => [],
                'newArrivals' => [],
            ]);
        }

        $bestSellers = Cache::remember('storefront.home_best_sellers', 900, function () use ($productQuery): array {
            $sales = OrderItem::query()
                ->join('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
                ->join('sub_orders', 'order_items.sub_order_id', '=', 'sub_orders.id')
                ->join('orders', 'sub_orders.order_id', '=', 'orders.id')
                ->where('orders.payment_status', 'odendi')
                ->whereNotIn('sub_orders.status', ['iptal', 'iade'])
                ->selectRaw('product_variants.product_id, SUM(order_items.quantity) as sold_units')
                ->groupBy('product_variants.product_id');

            $items = $productQuery->base()
                ->joinSub($sales, 'product_sales', fn ($join) => $join->on('products.id', '=', 'product_sales.product_id'))
                ->addSelect('product_sales.sold_units')
                ->orderByDesc('product_sales.sold_units')
                ->orderByDesc('products.id')
                ->limit(8)
                ->get();

            return ProductCardResource::collection($items)->resolve();
        });

        $newArrivals = Cache::remember('storefront.home_new_arrivals', 900, function () use ($productQuery): array {
            $items = $productQuery->base()
                ->orderByDesc('products.created_at')
                ->orderByDesc('products.id')
                ->limit(8)
                ->get();

            return ProductCardResource::collection($items)->resolve();
        });

        return Inertia::render('Storefront/Home', [
            'search' => '',
            'searchResults' => null,
            'filters' => [
                'category' => $filters['category'],
                'brand' => $filters['brand'],
                'min' => $filters['min'],
                'max' => $filters['max'],
                'color' => $filters['color'],
                'size' => $filters['size'],
                'rating' => $filters['rating'],
            ],
            'sort' => $sort,
            'filterOptions' => [],
            'banners' => $cache->activeBanners(),
            'featuredCategories' => $cache->featuredCategories(),
            'bestSellers' => $bestSellers,
            'newArrivals' => $newArrivals,
        ]);
    }
}
