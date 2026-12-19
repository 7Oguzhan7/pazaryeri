<?php

namespace App\Http\Controllers\Account;

use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BuildStorefrontProductQuery $productQuery): Response
    {
        $user = $request->user();
        $defaultAddress = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();

        $recentFavorites = [];
        if ($user->canShop()) {
            $favoriteIds = $user->favorites()->pluck('products.id')->take(4)->all();
            if ($favoriteIds !== []) {
                $products = $productQuery->base()
                    ->whereIn('products.id', $favoriteIds)
                    ->get();
                $recentFavorites = ProductCardResource::collection($products)->resolve();
            }
        }

        return Inertia::render('Account/Dashboard', [
            'stats' => [
                'addressCount' => $user->addresses()->count(),
                'orderCount' => $user->orders()->count(),
                'favoriteCount' => $user->favorites()->count(),
            ],
            'defaultAddress' => $defaultAddress
                ? [
                    'id' => $defaultAddress->id,
                    'title' => $defaultAddress->title,
                    'city' => $defaultAddress->city,
                    'district' => $defaultAddress->district,
                    'fullAddress' => $defaultAddress->full_address,
                ]
                : null,
            'recentFavorites' => $recentFavorites,
        ]);
    }
}
