<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCartItemQuantityAction
{
    public function handle(?User $user, string $sessionId, CartItem $cartItem, int $quantity): void
    {
        DB::transaction(function () use ($user, $sessionId, $cartItem, $quantity): void {
            $cart = $this->resolveCart($user, $sessionId);

            abort_unless($cart && (int) $cartItem->cart_id === $cart->id, 404);

            $variant = ProductVariant::query()
                ->whereHas('product', fn ($query) => $query
                    ->where('status', 'aktif')
                    ->whereHas('seller', fn ($sellerQuery) => $sellerQuery
                        ->where('status', Seller::STATUS_APPROVED)))
                ->lockForUpdate()
                ->find($cartItem->variant_id);

            if (! $variant || $variant->stock < 1) {
                $cartItem->delete();

                throw ValidationException::withMessages([
                    'quantity' => 'Bu ürün şu anda stokta bulunmuyor ve sepetinizden kaldırıldı.',
                ]);
            }

            if ($quantity > $variant->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stokta en fazla {$variant->stock} adet ürün bulunuyor.",
                ]);
            }

            $cartItem->update(['quantity' => $quantity]);
        });
    }

    private function resolveCart(?User $user, string $sessionId): ?Cart
    {
        $query = Cart::query();

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $query->whereNull('user_id')->where('session_id', $sessionId);
        }

        return $query->first();
    }
}
