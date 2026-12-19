<?php

namespace App\Http\Controllers\Account;

use App\Actions\Orders\TransitionSubOrderStatusAction;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Order::class);

        $orders = $request->user()
            ->orders()
            ->with([
                'subOrders.seller:id,store_name,slug',
                'subOrders.items',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'orderNumber' => $order->order_number,
                'total' => $order->total,
                'paymentStatus' => $order->payment_status,
                'createdAt' => $order->created_at?->format('d.m.Y H:i'),
                'city' => $order->address['city'] ?? '',
                'district' => $order->address['district'] ?? '',
                'subOrderCount' => $order->subOrders->count(),
                'itemCount' => $order->subOrders->sum(fn (SubOrder $sub): int => $sub->items->sum('quantity')),
                'stores' => $order->subOrders->map(fn (SubOrder $sub): array => [
                    'subOrderNumber' => $sub->sub_order_number,
                    'sellerName' => $sub->seller->store_name,
                    'status' => $sub->status,
                ])->all(),
            ]);

        return Inertia::render('Account/Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load([
            'subOrders.seller:id,store_name,slug',
            'subOrders.items.variant.product:id,name,slug',
            'subOrders.items.returnRequest',
            'subOrders.items.review',
            'payments',
        ]);

        /** @var Payment|null $latestPayment */
        $latestPayment = $order->payments->sortByDesc('id')->first();

        return Inertia::render('Account/Orders/Show', [
            'justCompleted' => $request->boolean('basarili'),
            'order' => [
                'id' => $order->id,
                'orderNumber' => $order->order_number,
                'createdAt' => $order->created_at?->format('d.m.Y H:i'),
                'paymentStatus' => $order->payment_status,
                'couponCode' => $order->coupon_code,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'shipping' => $order->shipping,
                'total' => $order->total,
                'address' => $order->address,
                'payment' => $latestPayment
                    ? [
                        'provider' => $latestPayment->provider,
                        'transactionId' => $latestPayment->transaction_id,
                        'amount' => $latestPayment->amount,
                        'status' => $latestPayment->status,
                    ]
                    : null,
                'subOrders' => $order->subOrders->map(function (SubOrder $subOrder): array {
                    $statusEnum = $subOrder->statusEnum();
                    $wasDelivered = $statusEnum === SubOrderStatus::Delivered
                        || ($statusEnum === SubOrderStatus::Returned && $subOrder->delivered_at !== null);
                    $deliveredAt = $subOrder->delivered_at ?? ($wasDelivered ? $subOrder->updated_at : null);
                    $returnDeadline = $deliveredAt?->copy()->addDays(TransitionSubOrderStatusAction::RETURN_WINDOW_DAYS);
                    $windowExpired = $returnDeadline !== null && now()->greaterThan($returnDeadline);

                    return [
                        'id' => $subOrder->id,
                        'subOrderNumber' => $subOrder->sub_order_number,
                        'status' => $statusEnum->value,
                        'statusLabel' => $statusEnum->label(),
                        'canCancel' => $statusEnum === SubOrderStatus::PendingApproval,
                        'subtotal' => $subOrder->subtotal,
                        'shippingCost' => $subOrder->shipping_cost,
                        'cargoCompany' => $subOrder->cargo_company,
                        'trackingNumber' => $subOrder->tracking_number,
                        'shippedAt' => $subOrder->shipped_at?->format('d.m.Y H:i'),
                        'deliveredAt' => $deliveredAt?->format('d.m.Y H:i'),
                        'returnDeadline' => $returnDeadline?->format('d.m.Y'),
                        'sellerName' => $subOrder->seller->store_name,
                        'sellerSlug' => $subOrder->seller->slug,
                        'items' => $subOrder->items->map(fn (OrderItem $item): array => [
                            'id' => $item->id,
                            'productName' => $item->product_name,
                            'productSlug' => $item->variant?->product?->slug,
                            'price' => $item->price,
                            'quantity' => $item->quantity,
                            'lineTotal' => number_format(((float) $item->price) * $item->quantity, 2, '.', ''),
                            'canRequestReturn' => $wasDelivered && ! $windowExpired && $item->returnRequest === null,
                            'returnWindowExpired' => $wasDelivered && $windowExpired && $item->returnRequest === null,
                            'returnRequest' => $item->returnRequest
                                ? [
                                    'id' => $item->returnRequest->id,
                                    'status' => $item->returnRequest->status,
                                    'statusLabel' => $item->returnRequest->statusEnum()->label(),
                                    'reason' => $item->returnRequest->reason,
                                    'refundAmount' => $item->returnRequest->refund_amount,
                                    'sellerNote' => $item->returnRequest->seller_note,
                                    'createdAt' => $item->returnRequest->created_at?->format('d.m.Y H:i'),
                                    'decidedAt' => $item->returnRequest->decided_at?->format('d.m.Y H:i'),
                                ]
                                : null,
                            'canWriteReview' => $wasDelivered && $item->review === null && $item->variant?->product?->slug !== null,
                            'review' => $item->review
                                ? [
                                    'id' => $item->review->id,
                                    'rating' => $item->review->rating,
                                    'isApproved' => $item->review->is_approved,
                                ]
                                : null,
                        ])->all(),
                    ];
                })->all(),
            ],
        ]);
    }
}
