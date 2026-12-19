<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());
        $roleFilter = $request->string('rol')->toString();

        $query = User::query()
            ->with(['roles:id,name', 'seller:id,user_id,store_name,status'])
            ->withCount('orders')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($roleFilter, ['admin', 'seller', 'customer'], true)) {
            $query->whereHas('roles', fn ($rq) => $rq->where('name', $roleFilter));
        }

        $users = $query
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'isVerified' => $user->email_verified_at !== null,
                'roles' => $user->roles->pluck('name')->all(),
                'storeName' => $user->seller?->store_name,
                'sellerStatus' => $user->seller?->status,
                'ordersCount' => $user->orders_count,
                'createdAt' => $user->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'filters' => [
                'q' => $search,
                'rol' => $roleFilter,
            ],
            'users' => $users,
        ]);
    }
}
