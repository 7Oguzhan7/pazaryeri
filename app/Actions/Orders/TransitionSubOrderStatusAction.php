<?php

namespace App\Actions\Orders;

use App\Actions\Storefront\StorefrontCache;
use App\Enums\SubOrderStatus;
use App\Models\ProductVariant;
use App\Models\SubOrder;
use App\Notifications\SubOrderStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionSubOrderStatusAction
{
    public const RETURN_WINDOW_DAYS = 14;

    public function handle(
        SubOrder $subOrder,
        SubOrderStatus $targetStatus,
        ?string $cargoCompany = null,
        ?string $trackingNumber = null,
        bool $triggeredByReturnApproval = false,
        bool $sendNotification = true,
    ): SubOrder {
        if ($targetStatus === SubOrderStatus::Returned && ! $triggeredByReturnApproval) {
            throw ValidationException::withMessages([
                'status' => 'İade durumu yalnızca müşteri iade talebinin onaylanmasıyla oluşturulabilir.',
            ]);
        }

        if ($targetStatus === SubOrderStatus::Shipped && (! $cargoCompany || ! $trackingNumber)) {
            throw ValidationException::withMessages([
                'cargo_company' => 'Kargoya verilen sipariş için kargo firması ve takip numarası zorunludur.',
            ]);
        }

        $previousStatus = null;

        $updatedSubOrder = DB::transaction(function () use (
            $subOrder,
            $targetStatus,
            $cargoCompany,
            $trackingNumber,
            &$previousStatus,
        ): SubOrder {
            $locked = SubOrder::query()
                ->whereKey($subOrder->id)
                ->lockForUpdate()
                ->with(['order.user', 'seller', 'items'])
                ->firstOrFail();

            $currentStatus = $locked->statusEnum();
            $previousStatus = $currentStatus;

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Geçersiz durum geçişi: “{$currentStatus->label()}” durumundaki sipariş “{$targetStatus->label()}” durumuna geçirilemez.",
                ]);
            }

            $updates = [
                'status' => $targetStatus->value,
            ];

            if ($targetStatus === SubOrderStatus::Shipped) {
                $updates['cargo_company'] = $cargoCompany;
                $updates['tracking_number'] = $trackingNumber;
                $updates['shipped_at'] = now();
            }

            if ($targetStatus === SubOrderStatus::Delivered) {
                $updates['delivered_at'] = $locked->delivered_at ?? now();
            }

            if ($targetStatus === SubOrderStatus::Cancelled) {
                $variantIds = $locked->items->pluck('variant_id')->unique()->sort()->values()->all();
                $lockedVariants = ProductVariant::query()
                    ->whereIn('id', $variantIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($locked->items as $item) {
                    /** @var ProductVariant|null $variant */
                    $variant = $lockedVariants->get($item->variant_id);
                    $variant?->increment('stock', $item->quantity);
                }
            }

            $locked->update($updates);

            return $locked->fresh(['order.user', 'seller', 'items']);
        });

        if ($targetStatus === SubOrderStatus::Cancelled) {
            StorefrontCache::flush();
        }

        if ($sendNotification && $previousStatus instanceof SubOrderStatus && $updatedSubOrder->order->user) {
            $updatedSubOrder->order->user->notify(
                new SubOrderStatusChangedNotification(
                    subOrder: $updatedSubOrder,
                    previousStatus: $previousStatus,
                    newStatus: $targetStatus,
                ),
            );
        }

        return $updatedSubOrder;
    }
}
