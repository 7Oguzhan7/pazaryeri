<?php

namespace App\Policies;

use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\Seller;
use App\Models\User;

class OrderReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isApprovedSeller($user);
    }

    public function create(User $user, OrderItem $orderItem): bool
    {
        if (! $user->canShop()) {
            return false;
        }

        $orderItem->loadMissing('subOrder.order');

        return (int) $orderItem->subOrder->order->user_id === $user->id;
    }

    public function decide(User $user, OrderReturn $orderReturn): bool
    {
        if (! $this->isApprovedSeller($user)) {
            return false;
        }

        $orderReturn->loadMissing('orderItem.subOrder');

        return (int) $orderReturn->orderItem->subOrder->seller_id === (int) $user->seller?->id;
    }

    private function isApprovedSeller(User $user): bool
    {
        $user->loadMissing(['roles', 'seller']);

        return $user->hasRole('seller') && $user->seller?->status === Seller::STATUS_APPROVED;
    }
}
