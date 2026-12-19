<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MergeGuestCartAction
{
    public function handle(User $user, string $guestSessionId, ?int $guestCartId = null): void
    {
        if (($guestSessionId === '' && $guestCartId === null) || ! $user->canShop()) {
            return;
        }

        DB::transaction(function () use ($user, $guestSessionId, $guestCartId): void {
            $guestCart = Cart::query()
                ->whereNull('user_id')
                ->where(function ($query) use ($guestSessionId, $guestCartId): void {
                    if ($guestCartId !== null) {
                        $query->whereKey($guestCartId);
                        if ($guestSessionId !== '') {
                            $query->orWhere('session_id', $guestSessionId);
                        }
                    } else {
                        $query->where('session_id', $guestSessionId);
                    }
                })
                ->with('items')
                ->lockForUpdate()
                ->first();

            if (! $guestCart || $guestCart->items->isEmpty()) {
                $guestCart?->delete();

                return;
            }

            $userCart = $user->cart()->lockForUpdate()->firstOrCreate();

            foreach ($guestCart->items as $guestItem) {
                $variant = ProductVariant::query()
                    ->whereHas('product', fn ($query) => $query
                        ->where('status', 'aktif')
                        ->whereHas('seller', fn ($sellerQuery) => $sellerQuery
                            ->where('status', Seller::STATUS_APPROVED)))
                    ->lockForUpdate()
                    ->find($guestItem->variant_id);

                if (! $variant || $variant->stock < 1) {
                    continue;
                }

                $existingItem = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();

                $mergedQuantity = min(
                    $variant->stock,
                    ($existingItem?->quantity ?? 0) + $guestItem->quantity,
                );

                if ($mergedQuantity < 1) {
                    continue;
                }

                if ($existingItem) {
                    $existingItem->update(['quantity' => $mergedQuantity]);
                } else {
                    $userCart->items()->create([
                        'variant_id' => $variant->id,
                        'quantity' => $mergedQuantity,
                    ]);
                }
            }

            if ($userCart->coupon_id === null && $guestCart->coupon_id !== null) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $guestCart->delete();
        });
    }
}
