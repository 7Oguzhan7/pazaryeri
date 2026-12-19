<?php

namespace App\Actions\Seller;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Str;

class SubmitSellerApplicationAction
{
    /**
     * @param  array{store_name: string, tax_number: string, iban: string}  $data
     */
    public function handle(User $user, array $data): Seller
    {
        $user->loadMissing('seller');
        $seller = $user->seller;

        $attributes = [
            'store_name' => $data['store_name'],
            'slug' => $this->uniqueStoreSlug($data['store_name'], $user->id),
            'tax_number' => $data['tax_number'],
            'iban' => $data['iban'],
            'status' => Seller::STATUS_PENDING,
        ];

        if ($seller) {
            $seller->update($attributes);
        } else {
            $seller = $user->seller()->create($attributes);
        }

        $user->setRelation('seller', $seller);

        return $seller;
    }

    private function uniqueStoreSlug(string $storeName, int $userId): string
    {
        $baseSlug = Str::slug($storeName) ?: 'magaza';
        $slug = $baseSlug;
        $suffix = 2;

        while (Seller::query()->where('slug', $slug)->where('user_id', '!=', $userId)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
