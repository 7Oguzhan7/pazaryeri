<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Cart\CalculateCartTotalsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiCartItemStoreRequest;
use App\Http\Requests\Api\V1\ApiCartItemUpdateRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(Request $request, CalculateCartTotalsAction $calculator): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canShop(), 403, 'Yönetici ve satıcı hesaplarıyla alışveriş yapılamaz.');

        return response()->json([
            'success' => true,
            'data' => $this->formatCartPayload($user, $calculator),
        ]);
    }

    public function storeItem(
        ApiCartItemStoreRequest $request,
        CalculateCartTotalsAction $calculator,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        /** @var ProductVariant $variant */
        $variant = ProductVariant::query()
            ->with(['product.seller'])
            ->findOrFail($validated['variant_id']);

        $product = $variant->product;
        $seller = $product?->seller;

        if (! $product || ! $seller || $product->status !== 'aktif' || $seller->status !== Seller::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'variant_id' => ['Bu ürün şu anda satışta değil.'],
            ]);
        }

        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
        $existingItem = $cart->items()->where('variant_id', $variant->id)->first();
        $desiredQuantity = ($existingItem?->quantity ?? 0) + (int) $validated['quantity'];

        if ($desiredQuantity > $variant->stock) {
            throw ValidationException::withMessages([
                'quantity' => ["Stoktan fazla ürün eklenemez. Kalan stok: {$variant->stock}."],
            ]);
        }

        if ($existingItem) {
            $existingItem->update(['quantity' => $desiredQuantity]);
        } else {
            $cart->items()->create([
                'variant_id' => $variant->id,
                'quantity' => $desiredQuantity,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ürün sepete eklendi.',
            'data' => $this->formatCartPayload($user, $calculator),
        ], 201);
    }

    public function updateItem(
        ApiCartItemUpdateRequest $request,
        CartItem $cartItem,
        CalculateCartTotalsAction $calculator,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $cartItem->load(['cart', 'variant']);

        abort_unless((int) $cartItem->cart?->user_id === $user->id, 403, 'Bu sepet kalemini düzenleme yetkiniz yok.');

        $quantity = (int) $request->validated('quantity');
        if ($quantity > (int) ($cartItem->variant?->stock ?? 0)) {
            throw ValidationException::withMessages([
                'quantity' => ['İstenen adet mevcut stoğu aşıyor.'],
            ]);
        }

        $cartItem->update(['quantity' => $quantity]);

        return response()->json([
            'success' => true,
            'message' => 'Sepet güncellendi.',
            'data' => $this->formatCartPayload($user, $calculator),
        ]);
    }

    public function destroyItem(
        Request $request,
        CartItem $cartItem,
        CalculateCartTotalsAction $calculator,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canShop(), 403, 'Yönetici ve satıcı hesaplarıyla alışveriş yapılamaz.');

        $cartItem->load('cart');
        abort_unless((int) $cartItem->cart?->user_id === $user->id, 403, 'Bu sepet kalemini silme yetkiniz yok.');

        $cartItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ürün sepetten çıkarıldı.',
            'data' => $this->formatCartPayload($user, $calculator),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCartPayload(User $user, CalculateCartTotalsAction $calculator): array
    {
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->with([
                'coupon',
                'items.variant.product.seller:id,store_name,slug,status',
            ])
            ->first();

        $rawItems = [];
        foreach (($cart?->items ?? collect()) as $item) {
            $variant = $item->variant;
            $product = $variant?->product;
            $seller = $product?->seller;

            if (! $variant || ! $product || ! $seller) {
                continue;
            }

            $rawItems[] = [
                'id' => $item->id,
                'sellerId' => $seller->id,
                'sellerName' => $seller->store_name,
                'sellerSlug' => $seller->slug,
                'unitPrice' => $variant->active_price,
                'quantity' => $item->quantity,
                'meta' => [
                    'variantId' => $variant->id,
                    'productId' => $product->id,
                    'productName' => $product->name,
                    'productSlug' => $product->slug,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'stock' => (int) $variant->stock,
                ],
            ];
        }

        $couponPayload = $cart?->coupon ? [
            'code' => $cart->coupon->code,
            'type' => $cart->coupon->type,
            'value' => (string) $cart->coupon->value,
            'minTotal' => (string) $cart->coupon->min_total,
        ] : null;

        return $calculator->handle($rawItems, $couponPayload);
    }
}
