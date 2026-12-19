<?php

namespace App\Actions\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteAddressAction
{
    public function handle(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address): void {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $replacement = $user->addresses()->latest('id')->first();
                $replacement?->update(['is_default' => true]);
            }
        });
    }
}
