<?php

namespace App\Http\Middleware;

use App\Actions\Storefront\StorefrontCache;
use App\Models\Cart;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing([
                'roles:id,name',
                'seller:id,user_id,store_name,slug,status',
            ]);
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user
                    ? [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'isAdmin' => $user->hasRole('admin'),
                        'isApprovedSeller' => $user->hasRole('seller')
                            && $user->seller?->status === Seller::STATUS_APPROVED,
                        'sellerStoreName' => $user->seller?->store_name,
                        'sellerStoreSlug' => $user->seller?->slug,
                        'sellerStatus' => $user->seller?->status,
                        'canShop' => $user->canShop(),
                    ]
                    : null,
            ],
            'cartCount' => fn (): int => $this->cartCount($request),
            'favoriteIds' => fn (): array => $this->favoriteIds($user),
            'unreadNotificationCount' => fn (): int => $user ? $user->unreadNotifications()->count() : 0,
            'categories' => fn (): array => app(StorefrontCache::class)->categoriesTree(),
            'flash' => [
                'status' => fn (): ?string => $request->session()->get('status'),
            ],
            'search' => $request->string('q')->toString(),
            'locale' => app()->getLocale(),
        ];
    }

    private function cartCount(Request $request): int
    {
        $cartQuery = Cart::query();

        if ($request->user()) {
            $cartQuery->where('user_id', $request->user()->id);
        } else {
            $cartQuery->whereNull('user_id')->where('session_id', $request->session()->getId());
        }

        return (int) ($cartQuery->withSum('items', 'quantity')->value('items_sum_quantity') ?? 0);
    }

    /**
     * @return list<int>
     */
    private function favoriteIds(?User $user): array
    {
        if (! $user || ! $user->canShop()) {
            return [];
        }

        return $user->favorites()
            ->pluck('products.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
