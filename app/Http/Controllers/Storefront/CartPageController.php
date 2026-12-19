<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Cart\CalculateCartTotalsAction;
use App\Actions\Cart\ValidateCouponAction;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CartPageController extends Controller
{
    public function __invoke(
        Request $request,
        CalculateCartTotalsAction $calculator,
        ValidateCouponAction $couponValidator,
    ): Response {
        $cartQuery = Cart::query()->with([
            'coupon',
            'items.variant.product.seller:id,store_name,slug',
            'items.variant.product.brand:id,name',
            'items.variant.product.media',
        ]);

        if ($request->user()) {
            $cartQuery->where('user_id', $request->user()->id);
        } else {
            $cartQuery->whereNull('user_id')->where('session_id', $request->session()->getId());
        }

        $cart = $cartQuery->first();

        $rawItems = ($cart?->items ?? collect())
            ->filter(fn (CartItem $item): bool => $item->variant !== null && $item->variant->product !== null)
            ->map(function (CartItem $item): array {
                $variant = $item->variant;
                $product = $variant->product;

                return [
                    'id' => $item->id,
                    'sellerId' => $product->seller_id,
                    'sellerName' => $product->seller->store_name,
                    'sellerSlug' => $product->seller->slug,
                    'unitPrice' => $variant->active_price,
                    'quantity' => $item->quantity,
                    'meta' => [
                        'variantId' => $variant->id,
                        'productId' => $product->id,
                        'productName' => $product->name,
                        'productSlug' => $product->slug,
                        'brandName' => $product->brand?->name,
                        'image' => $this->productImage($product),
                        'variant' => collect([$variant->color, $variant->size])
                            ->filter()
                            ->implode(' / '),
                        'originalPrice' => (float) $variant->active_price < (float) $variant->price
                            ? $variant->price
                            : null,
                        'stock' => $variant->stock,
                    ],
                ];
            })
            ->values()
            ->all();

        $preliminary = $calculator->handle($rawItems);
        $couponPayload = null;
        $appliedCoupon = null;

        if ($cart?->coupon) {
            try {
                if ($preliminary['cartCount'] === 0) {
                    $cart->update(['coupon_id' => null]);
                } else {
                    $couponValidator->assertValidForSubtotal($cart->coupon, $preliminary['subtotal']);
                    $couponPayload = [
                        'code' => $cart->coupon->code,
                        'type' => $cart->coupon->type,
                        'value' => (string) $cart->coupon->value,
                        'minTotal' => (string) $cart->coupon->min_total,
                    ];
                }
            } catch (ValidationException) {
                $cart->update(['coupon_id' => null]);
            }
        }

        $calculated = $calculator->handle($rawItems, $couponPayload);

        if ($couponPayload !== null && $cart?->coupon) {
            $appliedCoupon = [
                'code' => $cart->coupon->code,
                'type' => $cart->coupon->type,
                'value' => (string) $cart->coupon->value,
                'minTotal' => (string) $cart->coupon->min_total,
                'discountAmount' => $calculated['discountAmount'],
            ];
        }

        return Inertia::render('Storefront/Cart/Show', [
            'items' => $calculated['items'],
            'sellerGroups' => $calculated['sellerGroups'],
            'subtotal' => $calculated['subtotal'],
            'summary' => [
                'subtotal' => $calculated['subtotal'],
                'shippingTotal' => $calculated['shippingTotal'],
                'discountAmount' => $calculated['discountAmount'],
                'grandTotal' => $calculated['grandTotal'],
                'freeShippingThreshold' => $calculator->formatCents(CalculateCartTotalsAction::FREE_SHIPPING_THRESHOLD_CENTS),
            ],
            'appliedCoupon' => $appliedCoupon,
            'cartCount' => $calculated['cartCount'],
        ]);
    }

    private function productImage(Product $product): ?string
    {
        /** @var Media|null $media */
        $media = $product->media->first(fn (Media $item): bool => $item->collection_name === 'products');
        if (! $media) {
            return null;
        }

        $publicUrl = $media->getCustomProperty('public_url');
        if (is_string($publicUrl) && $publicUrl !== '') {
            return $publicUrl;
        }

        if ($media->hasGeneratedConversion('thumb')) {
            return $media->getUrl('thumb');
        }

        return is_file($media->getPath()) ? $media->getUrl() : null;
    }
}
