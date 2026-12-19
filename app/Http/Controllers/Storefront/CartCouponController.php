<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Cart\CalculateCartTotalsAction;
use App\Actions\Cart\ValidateCouponAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ApplyCouponRequest;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartCouponController extends Controller
{
    public function store(
        ApplyCouponRequest $request,
        CalculateCartTotalsAction $calculator,
        ValidateCouponAction $validator,
    ): RedirectResponse {
        $cart = $this->resolveCart($request);

        if (! $cart || ! $cart->items()->exists()) {
            throw ValidationException::withMessages([
                'code' => 'Kupon uygulamak için sepetinizde ürün bulunmalıdır.',
            ]);
        }

        $cart->load(['items.variant.product.seller:id,store_name,slug']);

        $rawItems = $cart->items->map(fn (CartItem $item): array => [
            'id' => $item->id,
            'sellerId' => $item->variant->product->seller_id,
            'sellerName' => $item->variant->product->seller->store_name,
            'sellerSlug' => $item->variant->product->seller->slug,
            'unitPrice' => $item->variant->active_price,
            'quantity' => $item->quantity,
        ])->all();

        $totals = $calculator->handle($rawItems);
        $coupon = $validator->handle($request->validated('code'), $totals['subtotal']);

        $cart->update(['coupon_id' => $coupon->id]);

        return to_route('cart.show')->with('status', 'coupon-applied');
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($request->user() === null || $request->user()->canShop(), 403);

        $cart = $this->resolveCart($request);
        $cart?->update(['coupon_id' => null]);

        return to_route('cart.show')->with('status', 'coupon-removed');
    }

    private function resolveCart(Request $request): ?Cart
    {
        $query = Cart::query();

        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        } else {
            $query->whereNull('user_id')->where('session_id', $request->session()->getId());
        }

        return $query->first();
    }
}
