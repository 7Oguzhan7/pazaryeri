<?php

namespace App\Actions\Storefront;

use App\Models\Product;
use App\Models\Seller;
use App\Models\User;

class ToggleFavoriteAction
{
    public function handle(User $user, Product $product): string
    {
        $product->loadMissing('seller');

        abort_unless(
            $product->status === 'aktif' && $product->seller?->status === Seller::STATUS_APPROVED,
            404,
        );

        $changes = $user->favorites()->toggle($product->id);

        return count($changes['attached']) > 0
            ? 'favorite-added'
            : 'favorite-removed';
    }
}
