<?php

namespace App\Actions\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveAddressAction
{
    /**
     * @param  array{title: string, city: string, district: string, full_address: string, is_default?: bool}  $data
     */
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data): Address {
            $hasExistingAddresses = $user->addresses()->exists();
            $shouldBeDefault = ! $hasExistingAddresses || (bool) ($data['is_default'] ?? false);

            if ($shouldBeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create([
                'title' => trim($data['title']),
                'city' => $data['city'],
                'district' => $data['district'],
                'full_address' => trim($data['full_address']),
                'is_default' => $shouldBeDefault,
            ]);
        });
    }

    /**
     * @param  array{title: string, city: string, district: string, full_address: string, is_default?: bool}  $data
     */
    public function update(User $user, Address $address, array $data): Address
    {
        return DB::transaction(function () use ($user, $address, $data): Address {
            $wantsDefault = (bool) ($data['is_default'] ?? false);

            if ($wantsDefault) {
                $user->addresses()
                    ->whereKeyNot($address->id)
                    ->update(['is_default' => false]);
            }

            $shouldRemainDefault = $wantsDefault || (
                $address->is_default
                && ! $user->addresses()->whereKeyNot($address->id)->where('is_default', true)->exists()
            );

            $address->update([
                'title' => trim($data['title']),
                'city' => $data['city'],
                'district' => $data['district'],
                'full_address' => trim($data['full_address']),
                'is_default' => $shouldRemainDefault,
            ]);

            return $address->refresh();
        });
    }
}
