<?php

namespace App\Policies;

use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;

class SubOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isApprovedSeller($user);
    }

    public function view(User $user, SubOrder $subOrder): bool
    {
        $user->loadMissing(['roles', 'seller']);

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($this->isApprovedSeller($user) && (int) $subOrder->seller_id === (int) $user->seller?->id) {
            return true;
        }

        $subOrder->loadMissing('order');

        return $user->canShop() && (int) $subOrder->order->user_id === $user->id;
    }

    public function updateStatus(User $user, SubOrder $subOrder): bool
    {
        return $this->isApprovedSeller($user)
            && (int) $subOrder->seller_id === (int) $user->seller?->id;
    }

    public function cancelByCustomer(User $user, SubOrder $subOrder): bool
    {
        $subOrder->loadMissing('order');

        return $user->canShop() && (int) $subOrder->order->user_id === $user->id;
    }

    private function isApprovedSeller(User $user): bool
    {
        $user->loadMissing(['roles', 'seller']);

        return $user->hasRole('seller') && $user->seller?->status === Seller::STATUS_APPROVED;
    }
}
