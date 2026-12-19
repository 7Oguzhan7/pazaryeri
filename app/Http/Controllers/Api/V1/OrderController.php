<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $perPage = max(1, min(50, (int) $request->integer('per_page', 15)));

        $paginator = Order::query()
            ->where('user_id', $user->id)
            ->with([
                'subOrders.seller:id,store_name,slug',
                'subOrders.items',
            ])
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with([
                'subOrders.seller:id,store_name,slug',
                'subOrders.items',
            ])
            ->firstOrFail();

        Gate::forUser($request->user())->authorize('view', $order);

        return response()->json([
            'success' => true,
            'data' => (new OrderResource($order))->resolve(),
        ]);
    }
}
