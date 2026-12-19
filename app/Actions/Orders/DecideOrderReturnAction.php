<?php

namespace App\Actions\Orders;

use App\Actions\Storefront\StorefrontCache;
use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Models\OrderReturn;
use App\Models\ProductVariant;
use App\Notifications\ReturnRequestDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecideOrderReturnAction
{
    public function __construct(
        private readonly TransitionSubOrderStatusAction $transitionSubOrder,
    ) {}

    public function handle(
        OrderReturn $orderReturn,
        ReturnStatus $decision,
        ?string $sellerNote = null,
    ): OrderReturn {
        if (! in_array($decision, [ReturnStatus::Approved, ReturnStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => 'İade talebi yalnızca onaylanabilir veya reddedilebilir.',
            ]);
        }

        $decidedReturn = DB::transaction(function () use ($orderReturn, $decision, $sellerNote): OrderReturn {
            $lockedReturn = OrderReturn::query()
                ->whereKey($orderReturn->id)
                ->lockForUpdate()
                ->with(['orderItem.subOrder.order.user', 'orderItem.subOrder.seller'])
                ->firstOrFail();

            $currentStatus = $lockedReturn->statusEnum();
            if (! $currentStatus->canTransitionTo($decision)) {
                throw ValidationException::withMessages([
                    'status' => "“{$currentStatus->label()}” durumundaki iade talebi tekrar karara bağlanamaz.",
                ]);
            }

            $lockedReturn->update([
                'status' => $decision->value,
                'seller_note' => $sellerNote,
                'decided_at' => now(),
            ]);

            if ($decision === ReturnStatus::Approved) {
                $item = $lockedReturn->orderItem;
                $variant = ProductVariant::query()
                    ->whereKey($item->variant_id)
                    ->lockForUpdate()
                    ->first();

                $variant?->increment('stock', $item->quantity);

                $subOrder = $item->subOrder;
                if ($subOrder->statusEnum() === SubOrderStatus::Delivered) {
                    $this->transitionSubOrder->handle(
                        subOrder: $subOrder,
                        targetStatus: SubOrderStatus::Returned,
                        triggeredByReturnApproval: true,
                        sendNotification: false,
                    );
                }
            }

            return $lockedReturn->fresh(['orderItem.subOrder.order.user', 'orderItem.subOrder.seller']);
        });

        if ($decision === ReturnStatus::Approved) {
            StorefrontCache::flush();
        }

        $customer = $decidedReturn->orderItem->subOrder->order->user;
        if ($customer) {
            $customer->notify(new ReturnRequestDecisionNotification($decidedReturn, $decision));
        }

        return $decidedReturn;
    }
}
