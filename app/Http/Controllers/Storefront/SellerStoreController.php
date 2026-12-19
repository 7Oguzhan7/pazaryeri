<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Http\Controllers\Controller;
use App\Models\Seller;
use Inertia\Inertia;
use Inertia\Response;

class SellerStoreController extends Controller
{
    public function __invoke(string $slug, BuildStorefrontProductQuery $productQuery): Response
    {
        $seller = Seller::query()
            ->where('slug', $slug)
            ->where('status', Seller::STATUS_APPROVED)
            ->firstOrFail();

        $query = $productQuery->base()
            ->where('products.seller_id', $seller->id)
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id');

        return Inertia::render('Storefront/Store/Show', [
            'store' => [
                'name' => $seller->store_name,
                'slug' => $seller->slug,
                'joinedYear' => $seller->created_at?->year ?? now()->year,
            ],
            'products' => $productQuery->paginate($query, 24),
        ]);
    }
}
