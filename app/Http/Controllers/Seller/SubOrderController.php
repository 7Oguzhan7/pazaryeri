<?php

namespace App\Http\Controllers\Seller;

use App\Actions\Orders\TransitionSubOrderStatusAction;
use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\UpdateSubOrderStatusRequest;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SubOrderController extends Controller
{
    private const CARGO_COMPANIES = [
        'Yurtiçi Kargo',
        'Aras Kargo',
        'MNG Kargo',
        'Sürat Kargo',
        'PTT Kargo',
        'HepsiJET',
        'Trendyol Express',
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SubOrder::class);

        $user = $request->user();
        $user->loadMissing('seller');
        $seller = $user->seller;

        $statusFilter = $request->string('durum')->toString();
        $validStatus = SubOrderStatus::tryFrom($statusFilter);

        $baseQuery = SubOrder::query()->where('seller_id', $seller->id);

        $countsByStatus = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $subOrdersQuery = (clone $baseQuery)
            ->with([
                'order:id,user_id,order_number,address,payment_status,created_at',
                'order.user:id,name,email,phone',
                'items.returnRequest',
                'items.variant.product:id,name,slug',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($validStatus !== null) {
            $subOrdersQuery->where('status', $validStatus->value);
        }

        $subOrders = $subOrdersQuery
            ->paginate(12)
            ->withQueryString()
            ->through(function (SubOrder $subOrder): array {
                $statusEnum = $subOrder->statusEnum();

                return [
                    'id' => $subOrder->id,
                    'subOrderNumber' => $subOrder->sub_order_number,
                    'orderNumber' => $subOrder->order->order_number,
                    'createdAt' => $subOrder->created_at?->format('d.m.Y H:i'),
                    'shippedAt' => $subOrder->shipped_at?->format('d.m.Y H:i'),
                    'deliveredAt' => $subOrder->delivered_at?->format('d.m.Y H:i'),
                    'status' => $statusEnum->value,
                    'statusLabel' => $statusEnum->label(),
                    'allowedActions' => $statusEnum->sellerActionOptions(),
                    'subtotal' => $subOrder->subtotal,
                    'shippingCost' => $subOrder->shipping_cost,
                    'commissionAmount' => $subOrder->commission_amount,
                    'sellerAmount' => $subOrder->seller_amount,
                    'cargoCompany' => $subOrder->cargo_company,
                    'trackingNumber' => $subOrder->tracking_number,
                    'customerName' => $subOrder->order->user?->name ?? 'Müşteri',
                    'customerPhone' => $subOrder->order->address['recipient_phone']
                        ?? $subOrder->order->user?->phone,
                    'address' => $subOrder->order->address,
                    'items' => $subOrder->items->map(fn (OrderItem $item): array => [
                        'id' => $item->id,
                        'productName' => $item->product_name,
                        'productSlug' => $item->variant?->product?->slug,
                        'price' => $item->price,
                        'quantity' => $item->quantity,
                        'lineTotal' => number_format(((float) $item->price) * $item->quantity, 2, '.', ''),
                        'returnRequest' => $item->returnRequest
                            ? [
                                'id' => $item->returnRequest->id,
                                'status' => $item->returnRequest->status,
                                'statusLabel' => $item->returnRequest->statusEnum()->label(),
                                'reason' => $item->returnRequest->reason,
                                'refundAmount' => $item->returnRequest->refund_amount,
                                'sellerNote' => $item->returnRequest->seller_note,
                            ]
                            : null,
                    ])->all(),
                ];
            });

        $pendingReturnCount = OrderReturn::query()
            ->where('status', ReturnStatus::Requested->value)
            ->whereHas('orderItem.subOrder', fn ($q) => $q->where('seller_id', $seller->id))
            ->count();

        return Inertia::render('Seller/Orders/Index', [
            'storeName' => $seller->store_name,
            'activeFilter' => $validStatus?->value ?? '',
            'subOrders' => $subOrders,
            'cargoCompanies' => self::CARGO_COMPANIES,
            'pendingReturnCount' => $pendingReturnCount,
            'statusTabs' => [
                ['value' => '', 'label' => 'Tümü', 'count' => (int) $countsByStatus->sum()],
                ...collect(SubOrderStatus::cases())->map(fn (SubOrderStatus $case): array => [
                    'value' => $case->value,
                    'label' => $case->label(),
                    'count' => (int) ($countsByStatus[$case->value] ?? 0),
                ])->all(),
            ],
        ]);
    }

    public function updateStatus(
        UpdateSubOrderStatusRequest $request,
        SubOrder $subOrder,
        TransitionSubOrderStatusAction $transition,
    ): RedirectResponse {
        $validated = $request->validated();

        $transition->handle(
            subOrder: $subOrder,
            targetStatus: SubOrderStatus::from($validated['status']),
            cargoCompany: $validated['cargo_company'] ?? null,
            trackingNumber: $validated['tracking_number'] ?? null,
        );

        return back()->with('status', 'sub-order-status-updated');
    }
}
