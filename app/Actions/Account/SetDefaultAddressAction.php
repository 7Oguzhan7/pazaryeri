<?php

namespace App\Actions\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetDefaultAddressAction
{
    public function handle(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address): void {
            $user->addresses()
                ->whereKeyNot($address->id)
                ->update(['is_default' => false]);

            $address->update(['is_default' => true]);
        });
    }
}
