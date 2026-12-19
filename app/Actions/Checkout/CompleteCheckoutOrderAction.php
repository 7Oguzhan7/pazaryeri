<?php

namespace App\Actions\Checkout;

use App\Actions\Cart\CalculateCartTotalsAction;
use App\Actions\Cart\ValidateCouponAction;
use App\Actions\Orders\CalculateCommissionAction;
use App\Actions\Storefront\StorefrontCache;
use App\Mail\OrderConfirmedMail;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompleteCheckoutOrderAction
{
    public function __construct(
        private readonly CalculateCartTotalsAction $calculator,
        private readonly ValidateCouponAction $couponValidator,
        private readonly CalculateCommissionAction $commissionCalculator,
    ) {}

    /**
     * Atomically creates 1 Order + 1 SubOrder per seller + OrderItems + Payment,
     * decrements locked variant stocks, increments coupon usage, clears the cart,
     * and dispatches queued confirmation email after transaction commit.
     *
     * @param  array{title: string, city: string, district: string, full_address: string, recipient_name?: string, recipient_phone?: string}  $frozenAddress
     * @param  array<string, mixed>  $rawPaymentResponse
     * @return array{order: Order, alreadyProcessed: bool}
     */
    public function handle(
        User $user,
        string $idempotencyKey,
        array $frozenAddress,
        string $transactionId,
        array $rawPaymentResponse = [],
    ): array {
        return Cache::lock("checkout:complete:{$user->id}:{$idempotencyKey}", 15)->block(5, function () use (
            $user,
            $idempotencyKey,
            $frozenAddress,
            $transactionId,
            $rawPaymentResponse,
        ): array {
            $existingOrder = Order::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingOrder) {
                return [
                    'order' => $existingOrder,
                    'alreadyProcessed' => true,
                ];
            }

            $order = DB::transaction(function () use (
                $user,
                $idempotencyKey,
                $frozenAddress,
                $transactionId,
                $rawPaymentResponse,
            ): Order {
                $duplicateInTx = Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($duplicateInTx) {
                    return $duplicateInTx;
                }

                $cart = Cart::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $cart) {
                    throw new CheckoutException('Aktif alışveriş sepetiniz bulunamadı.', 'empty_cart');
                }

                $cartItems = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->orderBy('variant_id')
                    ->lockForUpdate()
                    ->get();

                if ($cartItems->isEmpty()) {
                    throw new CheckoutException('Sepetinizde satın alınacak ürün bulunmuyor.', 'empty_cart');
                }

                $variantIds = $cartItems->pluck('variant_id')->unique()->sort()->values()->all();

                // Zorunlu Tasarım Kuralı 3: Stok product_variants tablosundadır ve ödeme onayında transaction + lockForUpdate() ile düşülür.
                $lockedVariants = ProductVariant::query()
                    ->whereIn('id', $variantIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->with(['product.seller', 'product.category.parent'])
                    ->get()
                    ->keyBy('id');

                $calculationItems = [];
                $sellersById = [];

                foreach ($cartItems as $cartItem) {
                    /** @var ProductVariant|null $variant */
                    $variant = $lockedVariants->get($cartItem->variant_id);
                    $product = $variant?->product;
                    $seller = $product?->seller;

                    if (
                        ! $variant
                        || ! $product
                        || ! $seller
                        || $product->status !== 'aktif'
                        || $seller->status !== Seller::STATUS_APPROVED
                    ) {
                        throw new CheckoutException(
                            'Sepetinizdeki ürünlerden biri artık satışta değil.',
                            'product_unavailable',
                        );
                    }

                    if ($variant->stock < $cartItem->quantity) {
                        throw new CheckoutException(
                            "“{$product->name}” ürünü için yeterli stok kalmadı (Kalan stok: {$variant->stock}).",
                            'insufficient_stock',
                        );
                    }

                    $sellersById[$seller->id] = $seller;

                    $variantLabel = collect([$variant->color, $variant->size])
                        ->filter()
                        ->implode(' / ');

                    $frozenProductName = $variantLabel !== ''
                        ? "{$product->name} ({$variantLabel})"
                        : $product->name;

                    $categoryCommissionRate = (string) (
                        $product->category?->commission_rate
                        ?? $product->category?->parent?->commission_rate
                        ?? $seller->commission_rate
                        ?? '10.00'
                    );

                    $calculationItems[] = [
                        'id' => $cartItem->id,
                        'sellerId' => $seller->id,
                        'sellerName' => $seller->store_name,
                        'sellerSlug' => $seller->slug,
                        'unitPrice' => $variant->active_price,
                        'quantity' => $cartItem->quantity,
                        'meta' => [
                            'variantId' => $variant->id,
                            'frozenProductName' => $frozenProductName,
                            'categoryCommissionRate' => $categoryCommissionRate,
                        ],
                    ];
                }

                $preliminaryTotals = $this->calculator->handle($calculationItems);

                $lockedCoupon = null;
                $couponPayload = null;

                if ($cart->coupon_id !== null) {
                    $lockedCoupon = Coupon::query()
                        ->whereKey($cart->coupon_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $lockedCoupon) {
                        throw new CheckoutException('Seçilen indirim kuponu artık geçerli değil.', 'invalid_coupon');
                    }

                    try {
                        $this->couponValidator->assertValidForSubtotal($lockedCoupon, $preliminaryTotals['subtotal']);
                    } catch (ValidationException $exception) {
                        $firstError = collect($exception->errors())->flatten()->first()
                            ?? 'İndirim kuponu artık geçerli değil.';
                        throw new CheckoutException((string) $firstError, 'invalid_coupon');
                    }

                    $couponPayload = [
                        'code' => $lockedCoupon->code,
                        'type' => $lockedCoupon->type,
                        'value' => (string) $lockedCoupon->value,
                        'minTotal' => (string) $lockedCoupon->min_total,
                    ];
                }

                $finalTotals = $this->calculator->handle($calculationItems, $couponPayload);

                // 1) Varyant stoklarını düş
                foreach ($cartItems as $cartItem) {
                    /** @var ProductVariant $variant */
                    $variant = $lockedVariants->get($cartItem->variant_id);
                    $variant->decrement('stock', $cartItem->quantity);
                }

                // 2) Kupon kullanılmış say (used_count artır)
                if ($lockedCoupon !== null) {
                    $lockedCoupon->increment('used_count');
                }

                // 3) Ana siparişi (orders) oluştur — Adres JSON kopyası ile
                $orderNumber = $this->uniqueOrderNumber();

                $order = Order::query()->create([
                    'user_id' => $user->id,
                    'coupon_id' => $lockedCoupon?->id,
                    'coupon_code' => $lockedCoupon?->code,
                    'order_number' => $orderNumber,
                    'idempotency_key' => $idempotencyKey,
                    'address' => $frozenAddress,
                    'subtotal' => $finalTotals['subtotal'],
                    'discount' => $finalTotals['discountAmount'],
                    'shipping' => $finalTotals['shippingTotal'],
                    'total' => $finalTotals['grandTotal'],
                    'payment_status' => 'odendi',
                ]);

                // 4) Satıcı başına 1 alt sipariş (sub_orders) + kategori bazlı komisyon + sipariş kalemleri (order_items) oluştur
                foreach ($finalTotals['sellerGroups'] as $groupIndex => $group) {
                    /** @var Seller $seller */
                    $seller = $sellersById[$group['sellerId']];

                    $commissionInputs = array_map(
                        static fn (array $groupItem): array => [
                            'unitPrice' => $groupItem['unitPrice'],
                            'quantity' => (int) $groupItem['quantity'],
                            'commissionRate' => (string) ($groupItem['categoryCommissionRate'] ?? $seller->commission_rate ?? '10.00'),
                        ],
                        $group['items'],
                    );
                    $commissionBreakdown = $this->commissionCalculator->handle($commissionInputs);

                    $subOrder = $order->subOrders()->create([
                        'seller_id' => $seller->id,
                        'sub_order_number' => sprintf('%s-S%d', $orderNumber, $groupIndex + 1),
                        'status' => 'onay_bekliyor',
                        'subtotal' => $group['subtotal'],
                        'shipping_cost' => $group['shippingCost'],
                        'commission_amount' => $commissionBreakdown['commissionAmount'],
                        'seller_amount' => $commissionBreakdown['sellerAmount'],
                    ]);

                    foreach ($group['items'] as $groupItem) {
                        $subOrder->items()->create([
                            'variant_id' => $groupItem['variantId'],
                            'product_name' => $groupItem['frozenProductName'],
                            'price' => $groupItem['unitPrice'],
                            'quantity' => $groupItem['quantity'],
                        ]);
                    }
                }

                // 5) Ödeme kaydını (payments) oluştur
                $order->payments()->create([
                    'provider' => 'iyzico',
                    'transaction_id' => $transactionId,
                    'amount' => $finalTotals['grandTotal'],
                    'status' => 'basarili',
                    'raw_response' => $rawPaymentResponse,
                ]);

                // 6) Sepeti boşalt
                $cart->items()->delete();
                $cart->update(['coupon_id' => null]);

                // 7) Sipariş onay e-postasını transaction commit sonrasında kuyruğa (queue) at
                Mail::to($user->email)->send(
                    (new OrderConfirmedMail($order))->afterCommit(),
                );

                return $order;
            });

            StorefrontCache::flush();

            return [
                'order' => $order,
                'alreadyProcessed' => false,
            ];
        });
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $candidate = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
