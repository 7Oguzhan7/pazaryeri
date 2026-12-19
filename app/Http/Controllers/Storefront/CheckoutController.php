<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Cart\CalculateCartTotalsAction;
use App\Actions\Cart\ValidateCouponAction;
use App\Actions\Checkout\CheckoutException;
use App\Actions\Checkout\CompleteCheckoutOrderAction;
use App\Actions\Checkout\IyzicoSandboxGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutPaymentRequest;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CheckoutController extends Controller
{
    public function show(
        Request $request,
        CalculateCartTotalsAction $calculator,
        ValidateCouponAction $couponValidator,
    ): Response|RedirectResponse {
        Gate::authorize('create', Order::class);

        $user = $request->user();
        $snapshot = $this->buildCartSnapshot($user, $calculator, $couponValidator);

        if ($snapshot['calculated']['cartCount'] === 0) {
            return to_route('cart.show')->with('status', 'checkout-empty-cart');
        }

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Address $address): array => [
                'id' => $address->id,
                'title' => $address->title,
                'city' => $address->city,
                'district' => $address->district,
                'fullAddress' => $address->full_address,
                'isDefault' => $address->is_default,
            ])
            ->all();

        return Inertia::render('Storefront/Checkout/Show', [
            'addresses' => $addresses,
            'locations' => config('locations', []),
            'sellerGroups' => $snapshot['calculated']['sellerGroups'],
            'summary' => [
                'subtotal' => $snapshot['calculated']['subtotal'],
                'shippingTotal' => $snapshot['calculated']['shippingTotal'],
                'discountAmount' => $snapshot['calculated']['discountAmount'],
                'grandTotal' => $snapshot['calculated']['grandTotal'],
            ],
            'appliedCoupon' => $snapshot['appliedCoupon'],
            'idempotencyKey' => (string) Str::uuid(),
            'testCards' => [
                [
                    'label' => 'Başarılı Test Kartı (iyzico MasterCard)',
                    'holder' => $user->name,
                    'number' => '5528790000000008',
                    'month' => '12',
                    'year' => '2030',
                    'cvc' => '123',
                    'outcome' => 'success',
                ],
                [
                    'label' => 'Yetersiz Bakiye / Hata Kartı (iyzico Sandbox)',
                    'holder' => $user->name,
                    'number' => '5526080000000004',
                    'month' => '12',
                    'year' => '2030',
                    'cvc' => '123',
                    'outcome' => 'decline',
                ],
            ],
        ]);
    }

    public function store(
        CheckoutPaymentRequest $request,
        CalculateCartTotalsAction $calculator,
        ValidateCouponAction $couponValidator,
        IyzicoSandboxGateway $gateway,
    ): RedirectResponse|HttpResponse {
        $user = $request->user();
        $validated = $request->validated();
        $idempotencyKey = $validated['idempotency_key'];

        // Idempotency kontrolü: Aynı sayfa iki kez gönderilirse mevcut siparişe yönlendir
        $existingOrder = Order::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingOrder) {
            return to_route('account.orders.show', [
                'order' => $existingOrder->order_number,
                'basarili' => 1,
            ]);
        }

        $snapshot = $this->buildCartSnapshot($user, $calculator, $couponValidator, strictStockCheck: true);
        $cart = $snapshot['cart'];

        if (! $cart || $snapshot['calculated']['cartCount'] === 0) {
            return to_route('cart.show')->with('status', 'checkout-empty-cart');
        }

        $address = $user->addresses()->findOrFail($validated['address_id']);
        $frozenAddress = [
            'title' => $address->title,
            'city' => $address->city,
            'district' => $address->district,
            'full_address' => $address->full_address,
            'recipient_name' => $user->name,
            'recipient_phone' => $user->phone,
        ];

        $nameParts = preg_split('/\s+/', trim($user->name), 2) ?: [$user->name];

        try {
            $init = $gateway->initializeThreeDS(
                intent: [
                    'user_id' => $user->id,
                    'cart_id' => $cart->id,
                    'idempotency_key' => $idempotencyKey,
                    'grand_total' => $snapshot['calculated']['grandTotal'],
                    'address' => $frozenAddress,
                    'buyer_name' => $user->name,
                    'buyer_first_name' => $nameParts[0] ?? 'Müşteri',
                    'buyer_last_name' => $nameParts[1] ?? 'Üye',
                    'buyer_email' => $user->email,
                    'buyer_phone' => $user->phone,
                    'buyer_ip' => $request->ip(),
                ],
                card: [
                    'card_holder_name' => $validated['card_holder_name'],
                    'card_number' => $validated['card_number'],
                    'expire_month' => $validated['expire_month'],
                    'expire_year' => $validated['expire_year'],
                    'cvc' => $validated['cvc'],
                ],
                callbackUrl: route('checkout.callback'),
            );
        } catch (CheckoutException $exception) {
            return to_route('checkout.failed', ['neden' => $exception->getMessage()]);
        }

        if ($init['mode'] === 'remote_html') {
            return response($init['htmlContent'] ?? '', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return redirect()->to($init['redirectUrl'] ?? route('checkout.show'));
    }

    public function showThreeDS(Request $request, string $token, IyzicoSandboxGateway $gateway): Response|RedirectResponse
    {
        Gate::authorize('create', Order::class);

        $intent = $gateway->getPendingIntent($token);
        if (! $intent || (int) ($intent['user_id'] ?? 0) !== $request->user()->id) {
            return to_route('checkout.failed', [
                'neden' => '3D Secure doğrulama oturumu bulunamadı veya süresi doldu.',
            ]);
        }

        return Inertia::render('Storefront/Checkout/ThreeDSecure', [
            'paymentSession' => [
                'token' => $token,
                'amount' => $intent['grand_total'],
                'maskedCard' => $intent['masked_card'] ?? '**** **** **** ****',
                'cardHolder' => $intent['card_holder'] ?? $request->user()->name,
                'demoSmsCode' => $intent['sms_code'] ?? IyzicoSandboxGateway::DEFAULT_SMS_CODE,
                'callbackUrl' => route('checkout.callback'),
            ],
        ]);
    }

    public function callback(
        Request $request,
        IyzicoSandboxGateway $gateway,
        CompleteCheckoutOrderAction $completeOrder,
    ): RedirectResponse {
        $verification = $gateway->verifyCallback($request->all());
        $intent = $verification['intent'];
        $token = (string) ($request->input('conversationId') ?? $request->input('token') ?? '');

        if (! $verification['approved'] || ! is_array($intent)) {
            if ($token !== '') {
                $gateway->forgetIntent($token);
            }

            return redirect()->to(
                route('checkout.failed', [
                    'neden' => $verification['errorMessage'] ?? 'Ödeme işlemi banka tarafından onaylanmadı.',
                ]),
                303,
            );
        }

        $user = User::query()->find($intent['user_id'] ?? 0);
        if (! $user) {
            $gateway->forgetIntent($token);

            return redirect()->to(
                route('checkout.failed', ['neden' => 'Kullanıcı oturumu doğrulanamadı.']),
                303,
            );
        }

        try {
            $completed = $completeOrder->handle(
                user: $user,
                idempotencyKey: (string) $intent['idempotency_key'],
                frozenAddress: $intent['address'],
                transactionId: (string) ($verification['transactionId'] ?? 'IYZ-UNKNOWN'),
                rawPaymentResponse: $verification['rawResponse'],
            );
        } catch (CheckoutException $exception) {
            $gateway->forgetIntent($token);

            return redirect()->to(
                route('checkout.failed', ['neden' => $exception->getMessage()]),
                303,
            );
        }

        $gateway->forgetIntent($token);

        return redirect()->to(
            route('account.orders.show', [
                'order' => $completed['order']->order_number,
                'basarili' => 1,
            ]),
            303,
        );
    }

    public function failed(Request $request): Response
    {
        Gate::authorize('create', Order::class);

        return Inertia::render('Storefront/Checkout/Failed', [
            'reason' => $request->string('neden')->toString()
                ?: 'Ödeme işlemi tamamlanamadı. Kartınızdan herhangi bir tutar tahsil edilmedi ve sepetiniz korundu.',
        ]);
    }

    /**
     * @return array{cart: ?Cart, calculated: array<string, mixed>, appliedCoupon: ?array<string, mixed>}
     */
    private function buildCartSnapshot(
        User $user,
        CalculateCartTotalsAction $calculator,
        ValidateCouponAction $couponValidator,
        bool $strictStockCheck = false,
    ): array {
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->with([
                'coupon',
                'items.variant.product.seller:id,store_name,slug,status',
                'items.variant.product.brand:id,name',
                'items.variant.product.media',
            ])
            ->first();

        $rawItems = [];
        foreach (($cart?->items ?? collect()) as $item) {
            /** @var CartItem $item */
            $variant = $item->variant;
            $product = $variant?->product;
            $seller = $product?->seller;

            if (! $variant || ! $product || ! $seller) {
                continue;
            }

            if ($strictStockCheck) {
                if ($product->status !== 'aktif' || $seller->status !== Seller::STATUS_APPROVED) {
                    throw ValidationException::withMessages([
                        'cart' => "“{$product->name}” ürünü şu anda satışa kapalıdır.",
                    ]);
                }

                if ($variant->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "“{$product->name}” ürünü için yeterli stok kalmadı (Mevcut: {$variant->stock}).",
                    ]);
                }
            }

            $rawItems[] = [
                'id' => $item->id,
                'sellerId' => $product->seller_id,
                'sellerName' => $seller->store_name,
                'sellerSlug' => $seller->slug,
                'unitPrice' => $variant->active_price,
                'quantity' => $item->quantity,
                'meta' => [
                    'productName' => $product->name,
                    'productSlug' => $product->slug,
                    'brandName' => $product->brand?->name,
                    'image' => $this->productImage($product),
                    'variant' => collect([$variant->color, $variant->size])->filter()->implode(' / '),
                ],
            ];
        }

        $preliminary = $calculator->handle($rawItems);
        $couponPayload = null;
        $appliedCoupon = null;

        if ($cart?->coupon && $preliminary['cartCount'] > 0) {
            try {
                $couponValidator->assertValidForSubtotal($cart->coupon, $preliminary['subtotal']);
                $couponPayload = [
                    'code' => $cart->coupon->code,
                    'type' => $cart->coupon->type,
                    'value' => (string) $cart->coupon->value,
                    'minTotal' => (string) $cart->coupon->min_total,
                ];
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
                'discountAmount' => $calculated['discountAmount'],
            ];
        }

        return [
            'cart' => $cart,
            'calculated' => $calculated,
            'appliedCoupon' => $appliedCoupon,
        ];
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
