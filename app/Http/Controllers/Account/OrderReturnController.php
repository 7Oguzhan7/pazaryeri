<?php

namespace App\Http\Controllers\Account;

use App\Actions\Orders\CreateOrderReturnAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreOrderReturnRequest;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;

class OrderReturnController extends Controller
{
    public function store(
        StoreOrderReturnRequest $request,
        OrderItem $orderItem,
        CreateOrderReturnAction $createReturn,
    ): RedirectResponse {
        $createReturn->handle(
            user: $request->user(),
            orderItem: $orderItem,
            reason: $request->validated()['reason'],
        );

        return back()->with('status', 'return-request-created');
    }
}
