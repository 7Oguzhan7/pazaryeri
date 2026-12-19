<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Cart\AddItemToCartAction;
use App\Actions\Cart\RemoveCartItemAction;
use App\Actions\Cart\UpdateCartItemQuantityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreCartItemRequest;
use App\Http\Requests\Storefront\UpdateCartItemRequest;
use App\Models\CartItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartItemController extends Controller
{
    public function store(StoreCartItemRequest $request, AddItemToCartAction $addItemToCart): RedirectResponse
    {
        $validated = $request->validated();
        $guestCartId = $request->user() ? null : $request->session()->get('guest_cart_id');

        $cart = $addItemToCart->handle(
            $request->user(),
            $request->session()->getId(),
            (int) $validated['variant_id'],
            (int) $validated['quantity'],
            is_numeric($guestCartId) ? (int) $guestCartId : null,
        );

        if ($request->user() === null) {
            $request->session()->put('guest_cart_id', $cart->id);
        }

        return to_route('cart.show')->with('status', 'cart-added');
    }

    public function update(
        UpdateCartItemRequest $request,
        CartItem $cartItem,
        UpdateCartItemQuantityAction $updateQuantity,
    ): RedirectResponse {
        $updateQuantity->handle(
            $request->user(),
            $request->session()->getId(),
            $cartItem,
            (int) $request->validated('quantity'),
        );

        return to_route('cart.show')->with('status', 'cart-updated');
    }

    public function destroy(
        Request $request,
        CartItem $cartItem,
        RemoveCartItemAction $removeItem,
    ): RedirectResponse {
        abort_unless($request->user() === null || $request->user()->canShop(), 403);

        $removeItem->handle(
            $request->user(),
            $request->session()->getId(),
            $cartItem,
        );

        return to_route('cart.show')->with('status', 'cart-item-removed');
    }
}
