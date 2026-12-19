<?php

namespace App\Http\Controllers\Seller;

use App\Actions\Orders\DecideOrderReturnAction;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\DecideOrderReturnRequest;
use App\Models\OrderReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReturnRequestController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', OrderReturn::class);

        $user = $request->user();
        $user->loadMissing('seller');
        $seller = $user->seller;

        $returns = OrderReturn::query()
            ->whereHas('orderItem.subOrder', fn ($q) => $q->where('seller_id', $seller->id))
            ->with([
                'orderItem.subOrder.order.user:id,name,email',
                'orderItem.variant.product:id,name,slug',
            ])
            ->orderByRaw("CASE WHEN status = 'talep_edildi' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->through(function (OrderReturn $orderReturn): array {
                $item = $orderReturn->orderItem;
                $subOrder = $item->subOrder;
                $statusEnum = $orderReturn->statusEnum();

                return [
                    'id' => $orderReturn->id,
                    'status' => $statusEnum->value,
                    'statusLabel' => $statusEnum->label(),
                    'canDecide' => $statusEnum === ReturnStatus::Requested,
                    'reason' => $orderReturn->reason,
                    'refundAmount' => $orderReturn->refund_amount,
                    'sellerNote' => $orderReturn->seller_note,
                    'createdAt' => $orderReturn->created_at?->format('d.m.Y H:i'),
                    'decidedAt' => $orderReturn->decided_at?->format('d.m.Y H:i'),
                    'productName' => $item->product_name,
                    'productSlug' => $item->variant?->product?->slug,
                    'quantity' => $item->quantity,
                    'subOrderNumber' => $subOrder->sub_order_number,
                    'orderNumber' => $subOrder->order->order_number,
                    'customerName' => $subOrder->order->user?->name ?? 'Müşteri',
                    'deliveredAt' => $subOrder->delivered_at?->format('d.m.Y H:i'),
                ];
            });

        return Inertia::render('Seller/Returns/Index', [
            'storeName' => $seller->store_name,
            'returns' => $returns,
        ]);
    }

    public function decide(
        DecideOrderReturnRequest $request,
        OrderReturn $orderReturn,
        DecideOrderReturnAction $decideReturn,
    ): RedirectResponse {
        $validated = $request->validated();

        $decideReturn->handle(
            orderReturn: $orderReturn,
            decision: ReturnStatus::from($validated['status']),
            sellerNote: $validated['seller_note'] ?? null,
        );

        return back()->with('status', 'return-request-decided');
    }
}
