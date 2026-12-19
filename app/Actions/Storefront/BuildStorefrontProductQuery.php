<?php

namespace App\Actions\Storefront;

use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class BuildStorefrontProductQuery
{
    public function base(): Builder
    {
        return Product::query()
            ->select([
                'products.id',
                'products.seller_id',
                'products.category_id',
                'products.brand_id',
                'products.name',
                'products.slug',
                'products.status',
                'products.created_at',
            ])
            ->storefrontAvailable()
            ->with([
                'brand:id,name,slug',
                'seller:id,store_name,slug',
                'variants' => fn ($query) => $query
                    ->select(['id', 'product_id', 'price', 'discount_price', 'stock'])
                    ->where('stock', '>', 0),
                'media',
            ])
            ->withAvg(['reviews as average_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($query) => $query->where('is_approved', true)]);
    }

    public function applySort(Builder $query, string $sort): Builder
    {
        if (in_array($sort, ['price_asc', 'price_desc'], true)) {
            $priceSubquery = ProductVariant::query()
                ->selectRaw('MIN(CASE WHEN discount_price IS NOT NULL AND discount_price > 0 AND discount_price < price THEN discount_price ELSE price END)')
                ->whereColumn('product_id', 'products.id')
                ->where('stock', '>', 0);

            $query->orderBy($priceSubquery, $sort === 'price_asc' ? 'asc' : 'desc');
        } elseif ($sort === 'rating') {
            $query
                ->orderByDesc('reviews_count')
                ->orderByDesc('average_rating');
        } else {
            $query->orderByDesc('products.created_at');
        }

        return $query->orderByDesc('products.id');
    }

    /**
     * @return array<string, mixed>
     */
    public function paginate(Builder $query, int $perPage = 24): array
    {
        /** @var LengthAwarePaginator<int, Product> $products */
        $products = $query->paginate($perPage)->withQueryString();

        return [
            'data' => ProductCardResource::collection($products->getCollection())->resolve(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
            'links' => $products->linkCollection(),
        ];
    }
}
