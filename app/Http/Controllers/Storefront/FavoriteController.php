<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\ToggleFavoriteAction;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(
        Request $request,
        Product $product,
        ToggleFavoriteAction $toggleFavorite,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->canShop(), 403);

        $status = $toggleFavorite->handle($user, $product);

        return back()->with('status', $status);
    }
}
