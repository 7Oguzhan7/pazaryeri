<?php

namespace App\Http\Controllers\Account;

use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavoritePageController extends Controller
{
    public function __invoke(Request $request, BuildStorefrontProductQuery $productQuery): Response
    {
        $user = $request->user();
        abort_unless($user && $user->canShop(), 403);

        $favoriteProductIds = $user->favorites()->pluck('products.id')->all();

        $query = $productQuery->base()
            ->whereIn('products.id', $favoriteProductIds)
            ->orderByDesc('products.id');

        return Inertia::render('Account/Favorites', [
            'favorites' => $productQuery->paginate($query, 24),
        ]);
    }
}
