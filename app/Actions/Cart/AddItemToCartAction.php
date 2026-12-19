<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddItemToCartAction
{
    public function handle(?User $user, string $sessionId, int $variantId, int $requestedQuantity, ?int $guestCartId = null): Cart
    {
        return DB::transaction(function () use ($user, $sessionId, $variantId, $requestedQuantity, $guestCartId): Cart {
            $variant = ProductVariant::query()
                ->whereHas('product', fn ($query) => $query
                    ->where('status', 'aktif')
                    ->whereHas('seller', fn ($sellerQuery) => $sellerQuery
                        ->where('status', Seller::STATUS_APPROVED)))
                ->lockForUpdate()
                ->findOrFail($variantId);

            if ($user) {
                $cart = $user->cart()->firstOrCreate();
            } else {
                $cart = $guestCartId
                    ? Cart::query()->whereNull('user_id')->find($guestCartId)
                    : null;

                if (! $cart) {
                    $cart = Cart::query()->firstOrCreate([
                        'user_id' => null,
                        'session_id' => $sessionId,
                    ]);
                } elseif ($cart->session_id !== $sessionId) {
                    $cart->update(['session_id' => $sessionId]);
                }
            }

            $cartItem = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            $quantity = ($cartItem?->quantity ?? 0) + $requestedQuantity;

            if ($quantity > $variant->stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stokta bu adette ürün bulunmuyor.',
                ]);
            }

            if ($cartItem) {
                $cartItem->update(['quantity' => $quantity]);
            } else {
                $cart->items()->create([
                    'variant_id' => $variant->id,
                    'quantity' => $quantity,
                ]);
            }

            return $cart;
        });
    }
}
