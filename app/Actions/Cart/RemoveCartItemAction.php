<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemoveCartItemAction
{
    public function handle(?User $user, string $sessionId, CartItem $cartItem): void
    {
        DB::transaction(function () use ($user, $sessionId, $cartItem): void {
            $query = Cart::query();

            if ($user) {
                $query->where('user_id', $user->id);
            } else {
                $query->whereNull('user_id')->where('session_id', $sessionId);
            }

            $cart = $query->first();

            abort_unless($cart && (int) $cartItem->cart_id === $cart->id, 404);

            $cartItem->delete();

            if (! $cart->items()->exists() && $cart->coupon_id !== null) {
                $cart->update(['coupon_id' => null]);
            }
        });
    }
}
