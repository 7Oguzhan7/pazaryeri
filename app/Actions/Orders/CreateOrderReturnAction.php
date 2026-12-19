<?php

namespace App\Actions\Orders;

use App\Actions\Cart\CalculateCartTotalsAction;
use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrderReturnAction
{
    public function __construct(
        private readonly CalculateCartTotalsAction $calculator,
    ) {}

    public function handle(User $user, OrderItem $orderItem, string $reason): OrderReturn
    {
        return DB::transaction(function () use ($user, $orderItem, $reason): OrderReturn {
            $lockedItem = OrderItem::query()
                ->whereKey($orderItem->id)
                ->lockForUpdate()
                ->with(['subOrder.order', 'returnRequest'])
                ->firstOrFail();

            $subOrder = $lockedItem->subOrder;
            $order = $subOrder->order;

            if ((int) $order->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'reason' => 'Bu sipariş kalemi hesabınıza ait değil.',
                ]);
            }

            if ($lockedItem->returnRequest !== null) {
                throw ValidationException::withMessages([
                    'reason' => 'Bu ürün için zaten oluşturulmuş bir iade talebiniz bulunuyor.',
                ]);
            }

            $status = $subOrder->statusEnum();
            $wasDelivered = $status === SubOrderStatus::Delivered
                || ($status === SubOrderStatus::Returned && $subOrder->delivered_at !== null);

            if (! $wasDelivered) {
                throw ValidationException::withMessages([
                    'reason' => 'Yalnızca teslim edilmiş ürünler için iade talebi oluşturulabilir.',
                ]);
            }

            $deliveredAt = $subOrder->delivered_at ?? $subOrder->updated_at;
            if ($deliveredAt !== null && now()->greaterThan($deliveredAt->copy()->addDays(TransitionSubOrderStatusAction::RETURN_WINDOW_DAYS))) {
                throw ValidationException::withMessages([
                    'reason' => 'Teslim tarihinden itibaren 14 günlük yasal iade süresi dolmuştur.',
                ]);
            }

            $unitCents = $this->calculator->amountToCents((string) $lockedItem->price);
            $refundCents = $unitCents * $lockedItem->quantity;

            return OrderReturn::query()->create([
                'order_item_id' => $lockedItem->id,
                'reason' => $reason,
                'status' => ReturnStatus::Requested->value,
                'refund_amount' => $this->calculator->formatCents($refundCents),
            ]);
        });
    }
}
