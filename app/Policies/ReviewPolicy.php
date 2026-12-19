<?php

namespace App\Policies;

use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user, Product $product): bool
    {
        if (! $user->canShop()) {
            return false;
        }

        return OrderItem::query()
            ->whereHas('variant', fn ($q) => $q->where('product_id', $product->id))
            ->whereHas('subOrder', function ($q) use ($user): void {
                $q->where(function ($deliveryQuery): void {
                    $deliveryQuery
                        ->where('status', SubOrderStatus::Delivered->value)
                        ->orWhere(function ($returnedAfterDelivery): void {
                            $returnedAfterDelivery
                                ->where('status', SubOrderStatus::Returned->value)
                                ->whereNotNull('delivered_at');
                        });
                })->whereHas('order', fn ($orderQuery) => $orderQuery
                    ->where('user_id', $user->id)
                    ->where('payment_status', 'odendi'));
            })
            ->whereDoesntHave('review')
            ->exists();
    }

    public function moderate(User $user, ?Review $review = null): bool
    {
        $user->loadMissing('roles');

        return $user->hasRole('admin');
    }
}
