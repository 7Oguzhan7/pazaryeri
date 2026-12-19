<?php

namespace App\Actions\Admin;

use App\Mail\SellerApplicationApprovedMail;
use App\Models\Seller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

class ReviewSellerApplicationAction
{
    public function approve(Seller $seller): void
    {
        $seller->loadMissing('user');

        DB::transaction(function () use ($seller): void {
            $seller->update(['status' => Seller::STATUS_APPROVED]);
            Role::findOrCreate('seller', 'web');
            $seller->user->syncRoles('seller');

            if ($seller->user?->email) {
                Mail::to($seller->user->email)->send(
                    (new SellerApplicationApprovedMail($seller))->afterCommit(),
                );
            }
        });
    }

    public function reject(Seller $seller): void
    {
        $seller->update(['status' => Seller::STATUS_REJECTED]);
    }
}
