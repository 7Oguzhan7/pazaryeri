<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;

class AddressPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canShop();
    }

    public function create(User $user): bool
    {
        return $user->canShop();
    }

    public function update(User $user, Address $address): bool
    {
        return $user->canShop() && (int) $address->user_id === $user->id;
    }

    public function delete(User $user, Address $address): bool
    {
        return $this->update($user, $address);
    }
}
